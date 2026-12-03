<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\ReceiptRequest;
use App\Http\Requests\VoidReceiptRequest;
use App\Models\PurchaseOrder;
use App\Models\Receipt;
use App\Notifications\NotificationDispatcher;
use App\Services\Inventory\ReceiptPoster;
use App\Services\Inventory\ReceiptVoider;
use App\Support\AuditLogger;
use App\Support\DocumentNumberGenerator;
use App\Support\FacilityAccess;
use App\Support\FacilityQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Penerimaan fisik: input (draft) oleh gudang, posting stok oleh verifikator berbeda (BR-05).
 */
class ReceiptController extends ApiController
{
    public function __construct(
        private readonly ReceiptPoster $poster,
        private readonly ReceiptVoider $voider,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Receipt::class);

        $query = FacilityQuery::apply(Receipt::query()->with(['facility', 'supplier', 'purchaseOrder']), $request->user())
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('purchase_order_id'), fn ($q) => $q->where('purchase_order_id', (int) $request->query('purchase_order_id')))
            ->when($request->filled('q'), fn ($q) => $q->where('receipt_number', 'like', '%'.$request->string('q').'%'));

        $this->applySort($query, $request, ['id', 'receipt_number', 'received_at', 'total_amount'], 'id');

        return $this->paginated($query->paginate($this->perPage($request)));
    }

    public function store(ReceiptRequest $request): JsonResponse
    {
        $this->authorize('create', Receipt::class);

        $data = $request->validated();
        $this->ensureFacilityWritable($request, (int) $data['facility_id']);

        $order = null;

        if (! empty($data['purchase_order_id'])) {
            $order = PurchaseOrder::query()->findOrFail($data['purchase_order_id']);

            if ((int) $order->facility_id !== (int) $data['facility_id']) {
                return response()->json(['message' => 'Fasilitas penerimaan harus sama dengan fasilitas PO.'], 422);
            }
        }

        $receipt = DB::transaction(function () use ($data, $request, $order): Receipt {
            $items = [];

            foreach ((array) $data['items'] as $item) {
                if (is_array($item)) {
                    $items[] = $this->mapItem($item);
                }
            }

            $receipt = Receipt::query()->create([
                'facility_id' => (int) $data['facility_id'],
                'purchase_order_id' => $order?->getKey(),
                'receipt_number' => DocumentNumberGenerator::next((int) $data['facility_id'], 'RECEIPT'),
                'supplier_id' => (int) ($data['supplier_id'] ?? $order?->supplier_id),
                'invoice_no' => $data['invoice_no'] ?? null,
                'received_at' => $data['received_at'],
                'status' => 'draft',
                'total_amount' => (float) array_sum(array_column($items, 'subtotal')),
                'created_by' => $request->user()->getKey(),
            ]);

            foreach ($items as $item) {
                $receipt->items()->create($item);
            }

            return $receipt->refresh();
        });

        AuditLogger::write('RECEIPT', 'receipt.created', $receipt, null, $receipt->toArray(), $receipt->receipt_number);

        app(NotificationDispatcher::class)->notifyApprovers(
            $receipt,
            'receipt.verify',
            (int) $receipt->facility_id,
            'notifications.approval.receipt_draft',
            'notifications.approval.receipt_draft_body',
            ['ref' => $receipt->receipt_number],
            route('procurement.receipts.show', $receipt),
            $receipt->created_by,
        );

        return $this->created($receipt->load('items')->toArray());
    }

    public function show(Receipt $receipt): JsonResponse
    {
        $this->authorize('view', $receipt);

        return $this->ok($receipt->load(['items.drug', 'supplier', 'purchaseOrder', 'facility'])->toArray());
    }

    public function verify(Receipt $receipt): JsonResponse
    {
        $this->authorize('verify', $receipt);

        $posted = $this->poster->post($receipt, request()->user());

        AuditLogger::write('RECEIPT', 'receipt.posted', $posted, null, ['status' => $posted->status], $posted->receipt_number);

        if ($posted->created_by) {
            app(NotificationDispatcher::class)->notifyUser(
                (int) $posted->created_by,
                'notifications.approval.receipt_verified',
                'notifications.approval.receipt_verified_body',
                ['ref' => $posted->receipt_number],
                route('procurement.receipts.show', $posted),
                'success',
                'approval',
                $posted,
            );
        }

        return $this->ok($posted->load('items')->toArray());
    }

    public function void(VoidReceiptRequest $request, Receipt $receipt): JsonResponse
    {
        $this->authorize('void', $receipt);

        $voided = $this->voider->void($receipt, $request->user(), (string) $request->validated()['reason']);

        AuditLogger::write('RECEIPT', 'receipt.voided', $voided, null, [
            'status' => $voided->status,
            'void_reason' => $voided->void_reason,
        ], $voided->receipt_number);

        if ($voided->created_by) {
            app(NotificationDispatcher::class)->notifyUser(
                (int) $voided->created_by,
                'notifications.approval.receipt_voided',
                'notifications.approval.receipt_voided_body',
                ['ref' => $voided->receipt_number],
                route('procurement.receipts.show', $voided),
                'warning',
                'approval',
                $voided,
            );
        }

        return $this->ok($voided->load('items')->toArray());
    }

    public function destroy(Receipt $receipt): JsonResponse
    {
        $this->authorize('delete', $receipt);

        if ($receipt->status !== 'draft') {
            return response()->json(['message' => 'Penerimaan yang sudah diposting tidak bisa dihapus.'], 422);
        }

        $before = $receipt->toArray();
        $receipt->delete();

        AuditLogger::write('RECEIPT', 'receipt.deleted', $receipt, $before, null, $before['receipt_number'] ?? null);

        return $this->ok(['message' => 'Penerimaan draft dihapus.']);
    }

    private function ensureFacilityWritable(Request $request, int $facilityId): void
    {
        abort_unless((new FacilityAccess($request->user()))->canWrite($facilityId), 403, 'Tidak berwenang pada fasilitas ini.');
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    private function mapItem(array $item): array
    {
        $qtyBase = (float) $item['qty_base'];
        $unitPrice = (float) $item['unit_price'];

        return [
            'po_item_id' => $item['po_item_id'] ?? null,
            'drug_id' => (int) $item['drug_id'],
            'batch_no' => (string) $item['batch_no'],
            'expired_date' => (string) $item['expired_date'],
            'qty_pack' => (float) $item['qty_pack'],
            'qty_base' => $qtyBase,
            'fund_source_id' => (int) $item['fund_source_id'],
            'unit_price' => $unitPrice,
            'subtotal' => $qtyBase * $unitPrice,
            'condition' => $item['condition'] ?? 'good',
        ];
    }
}
