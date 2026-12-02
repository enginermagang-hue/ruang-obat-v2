<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\DestructionRequest;
use App\Models\Destruction;
use App\Models\DestructionItem;
use App\Models\StockLedger;
use App\Models\StockLot;
use App\Notifications\NotificationDispatcher;
use App\Support\AuditLogger;
use App\Support\DocumentNumberGenerator;
use App\Support\FacilityAccess;
use App\Support\FacilityQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Pemusnahan (FR-22d): BA + dua saksi. Stok hanya boleh dimusnahkan dari karantina,
 * dan baru dikeluarkan saat BA dieksekusi (ledger DESTRUCTION).
 */
class DestructionController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Destruction::class);

        $query = FacilityQuery::apply(Destruction::query()->with(['facility']), $request->user())
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')));

        return $this->paginated($this->applySort($query, $request, ['id', 'status', 'scheduled_at'], 'id')->paginate($this->perPage($request)));
    }

    public function store(DestructionRequest $request): JsonResponse
    {
        $this->authorize('create', Destruction::class);

        $data = $request->validated();

        abort_unless(
            (new FacilityAccess($request->user()))->canWrite((int) $data['facility_id']),
            403,
            'Tidak berwenang membuat BA pemusnahan fasilitas ini.'
        );

        $destruction = DB::transaction(function () use ($data): Destruction {
            $destruction = Destruction::query()->create([
                'facility_id' => (int) $data['facility_id'],
                'ba_number' => DocumentNumberGenerator::next((int) $data['facility_id'], 'MUSNAH'),
                'method' => $data['method'],
                'scheduled_at' => $data['scheduled_at'] ?? null,
                'witness_1' => $data['witness_1'],
                'witness_2' => $data['witness_2'],
                'witness_role' => $data['witness_role'],
                'file_path' => $data['file_path'] ?? null,
                'status' => 'draft',
            ]);

            foreach ((array) $data['items'] as $item) {
                if (! is_array($item)) {
                    continue;
                }

                /** @var StockLot $lot */
                $lot = StockLot::query()->whereKey($item['stock_lot_id'])->firstOrFail();

                if ((int) $lot->facility_id !== (int) $data['facility_id']) {
                    abort(422, 'Item pemusnahan memuat lot dari fasilitas lain.');
                }

                if ($lot->state !== 'QUARANTINE') {
                    abort(422, 'Hanya lot berstatus QUARANTINE yang boleh dimusnahkan.');
                }

                if ((float) $item['qty_base'] > (float) $lot->qty_on_hand_base) {
                    abort(422, 'Jumlah musnah melebihi saldo lot karantina.');
                }

                DestructionItem::query()->create([
                    'destruction_id' => $destruction->getKey(),
                    'stock_lot_id' => $lot->getKey(),
                    'qty_base' => (float) $item['qty_base'],
                ]);
            }

            return $destruction->refresh();
        });

        AuditLogger::write('DESTRUCTION', 'destruction.created', $destruction, null, $destruction->toArray(), $destruction->ba_number);

        return $this->created($destruction->load('items.stockLot.drug')->toArray());
    }

    public function show(Destruction $destruction): JsonResponse
    {
        $this->authorize('view', $destruction);

        return $this->ok($destruction->load(['items.stockLot.drug', 'facility', 'approver'])->toArray());
    }

    public function approve(Destruction $destruction): JsonResponse
    {
        $this->authorize('approve', $destruction);

        if ($destruction->status !== 'draft') {
            return response()->json(['message' => 'Hanya BA draft yang bisa disetujui.'], 422);
        }

        $destruction->forceFill([
            'status' => 'approved',
            'approved_by' => request()->user()->getKey(),
        ])->save();

        AuditLogger::write('DESTRUCTION', 'destruction.approved', $destruction, null, ['status' => 'approved'], $destruction->ba_number);

        app(NotificationDispatcher::class)->notifyFacilityAudience(
            [(int) $destruction->facility_id],
            'destruction.read',
            'approval',
            'notifications.approval.destruction_approved',
            'notifications.approval.destruction_approved_body',
            ['ref' => $destruction->ba_number],
            null,
            'success',
            $destruction,
        );

        return $this->ok($destruction->fresh()->toArray());
    }

    public function execute(Destruction $destruction): JsonResponse
    {
        $this->authorize('approve', $destruction);

        if ($destruction->status !== 'approved') {
            return response()->json(['message' => 'BA harus disetujui sebelum dieksekusi.'], 422);
        }

        DB::transaction(function () use ($destruction): void {
            foreach ($destruction->items()->get() as $item) {
                /** @var DestructionItem $item */
                /** @var StockLot $lot */
                $lot = StockLot::query()->whereKey($item->stock_lot_id)->lockForUpdate()->firstOrFail();

                $qty = (float) $item->qty_base;

                if ($qty > (float) $lot->qty_on_hand_base) {
                    abort(422, 'Saldo lot karantina tidak mencukupi.');
                }

                $newBalance = (float) $lot->qty_on_hand_base - $qty;

                StockLot::query()->whereKey($lot->getKey())->update([
                    'qty_on_hand_base' => $newBalance,
                    'state' => $newBalance <= 0 ? 'DESTROYED' : $lot->state,
                    'last_movement_at' => now(),
                    'updated_at' => now(),
                ]);

                StockLedger::query()->create([
                    'facility_id' => $destruction->facility_id,
                    'stock_lot_id' => $lot->getKey(),
                    'drug_id' => $lot->drug_id,
                    'batch_no' => $lot->batch_no,
                    'expired_date' => $lot->expired_date,
                    'fund_source_id' => $lot->fund_source_id,
                    'doc_type' => 'DESTRUCTION',
                    'doc_id' => $destruction->getKey(),
                    'doc_number' => $destruction->ba_number,
                    'qty_in_base' => 0,
                    'qty_out_base' => $qty,
                    'balance_after_base' => $newBalance,
                    'reason' => $destruction->method,
                    'created_by' => request()->user()->getKey(),
                ]);
            }

            $destruction->forceFill([
                'status' => 'completed',
                'executed_at' => now(),
            ])->save();
        });

        AuditLogger::write('DESTRUCTION', 'destruction.executed', $destruction, null, ['status' => 'completed'], $destruction->ba_number);

        app(NotificationDispatcher::class)->notifyFacilityAudience(
            [(int) $destruction->facility_id],
            'destruction.read',
            'approval',
            'notifications.approval.destruction_executed',
            'notifications.approval.destruction_executed_body',
            ['ref' => $destruction->ba_number],
            null,
            'info',
            $destruction,
        );

        return $this->ok($destruction->fresh()->load('items')->toArray());
    }
}
