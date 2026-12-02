<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\DrugReturnRequest;
use App\Models\DrugReturn;
use App\Models\StockLedger;
use App\Models\StockLot;
use App\Notifications\NotificationDispatcher;
use App\Support\AuditLogger;
use App\Support\FacilityAccess;
use App\Support\FacilityQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Retur PBF (FR-22c): TTRB/RMA, stok keluar lewat ledger RETURN_OUT saat dikirim.
 * Status: draft → approved → shipped → completed.
 */
class DrugReturnController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', DrugReturn::class);

        $query = FacilityQuery::apply(DrugReturn::query()->with(['stockLot.drug', 'supplier', 'facility']), $request->user())
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')));

        return $this->paginated($this->applySort($query, $request, ['id', 'status'], 'id')->paginate($this->perPage($request)));
    }

    public function store(DrugReturnRequest $request): JsonResponse
    {
        $this->authorize('create', DrugReturn::class);

        $data = $request->validated();

        /** @var StockLot $lot */
        $lot = StockLot::query()->findOrFail($data['stock_lot_id']);

        if ((int) $lot->facility_id !== (int) $data['facility_id']) {
            return response()->json(['message' => 'Lot tidak berada di fasilitas ini.'], 422);
        }

        abort_unless(
            (new FacilityAccess($request->user()))->canWrite((int) $data['facility_id']),
            403,
            'Tidak berwenang membuat retur fasilitas ini.'
        );

        if ((float) $data['qty_base'] > (float) $lot->qty_on_hand_base) {
            return response()->json(['message' => 'Jumlah retur melebihi saldo lot.'], 422);
        }

        $return = DrugReturn::query()->create([
            'facility_id' => (int) $data['facility_id'],
            'stock_lot_id' => $lot->getKey(),
            'supplier_id' => $data['supplier_id'] ?? null,
            'ttrb_no' => $data['ttrb_no'],
            'rma_no' => $data['rma_no'] ?? null,
            'qty_base' => (float) $data['qty_base'],
            'status' => 'draft',
        ]);

        AuditLogger::write('RETURN', 'return.created', $return, null, $return->toArray(), $return->ttrb_no);

        return $this->created($return->load('stockLot.drug')->toArray());
    }

    public function show(DrugReturn $return): JsonResponse
    {
        $this->authorize('view', $return);

        return $this->ok($return->load(['stockLot.drug', 'supplier', 'facility', 'approver'])->toArray());
    }

    public function approve(DrugReturn $return): JsonResponse
    {
        $this->authorize('approve', $return);

        if ($return->status !== 'draft') {
            return response()->json(['message' => 'Hanya retur draft yang bisa disetujui.'], 422);
        }

        $return->forceFill([
            'status' => 'approved',
            'approved_by' => request()->user()->getKey(),
        ])->save();

        AuditLogger::write('RETURN', 'return.approved', $return, null, ['status' => 'approved'], $return->ttrb_no);

        app(NotificationDispatcher::class)->notifyFacilityAudience(
            [(int) $return->facility_id],
            'return.read',
            'approval',
            'notifications.approval.return_approved',
            'notifications.approval.return_approved_body',
            ['ref' => $return->ttrb_no],
            null,
            'success',
            $return,
        );

        return $this->ok($return->fresh()->toArray());
    }

    public function ship(DrugReturn $return): JsonResponse
    {
        $this->authorize('update', $return);

        if ($return->status !== 'approved') {
            return response()->json(['message' => 'Retur harus disetujui sebelum dikirim.'], 422);
        }

        DB::transaction(function () use ($return): void {
            /** @var StockLot $lot */
            $lot = StockLot::query()->whereKey($return->stock_lot_id)->lockForUpdate()->firstOrFail();

            $qty = (float) $return->qty_base;

            if ($qty > (float) $lot->qty_on_hand_base) {
                abort(422, 'Saldo lot tidak mencukupi untuk retur ini.');
            }

            $newBalance = (float) $lot->qty_on_hand_base - $qty;

            StockLot::query()->whereKey($lot->getKey())->update([
                'qty_on_hand_base' => $newBalance,
                'last_movement_at' => now(),
                'updated_at' => now(),
            ]);

            StockLedger::query()->create([
                'facility_id' => $return->facility_id,
                'stock_lot_id' => $lot->getKey(),
                'drug_id' => $lot->drug_id,
                'batch_no' => $lot->batch_no,
                'expired_date' => $lot->expired_date,
                'fund_source_id' => $lot->fund_source_id,
                'doc_type' => 'RETURN_OUT',
                'doc_id' => $return->getKey(),
                'doc_number' => $return->ttrb_no,
                'qty_in_base' => 0,
                'qty_out_base' => $qty,
                'balance_after_base' => $newBalance,
                'reason' => $return->rma_no,
                'created_by' => request()->user()->getKey(),
            ]);

            $return->forceFill(['status' => 'shipped'])->save();
        });

        AuditLogger::write('RETURN', 'return.shipped', $return, null, ['status' => 'shipped'], $return->ttrb_no);

        app(NotificationDispatcher::class)->notifyFacilityAudience(
            [(int) $return->facility_id],
            'return.read',
            'approval',
            'notifications.approval.return_shipped',
            'notifications.approval.return_shipped_body',
            ['ref' => $return->ttrb_no],
            null,
            'info',
            $return,
        );

        return $this->ok($return->fresh()->toArray());
    }

    public function complete(DrugReturn $return): JsonResponse
    {
        $this->authorize('update', $return);

        if ($return->status !== 'shipped') {
            return response()->json(['message' => 'Hanya retur terkirim yang bisa diselesaikan.'], 422);
        }

        $return->forceFill(['status' => 'completed'])->save();

        AuditLogger::write('RETURN', 'return.completed', $return, null, ['status' => 'completed'], $return->ttrb_no);

        app(NotificationDispatcher::class)->notifyFacilityAudience(
            [(int) $return->facility_id],
            'return.read',
            'approval',
            'notifications.approval.return_completed',
            'notifications.approval.return_completed_body',
            ['ref' => $return->ttrb_no],
            null,
            'success',
            $return,
        );

        return $this->ok($return->fresh()->toArray());
    }
}
