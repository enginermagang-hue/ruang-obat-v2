<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\PurchaseOrderRequest;
use App\Models\PurchaseOrder;
use App\Notifications\NotificationDispatcher;
use App\Services\Procurement\PurchaseOrderService;
use App\Support\AuditLogger;
use App\Support\FacilityAccess;
use App\Support\FacilityQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PurchaseOrderController extends ApiController
{
    public function __construct(private readonly PurchaseOrderService $orders) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', PurchaseOrder::class);

        $query = FacilityQuery::apply(PurchaseOrder::query()->with(['facility', 'fundSource', 'supplier']), $request->user())
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('facility_id'), fn ($q) => $q->where('facility_id', (int) $request->query('facility_id')))
            ->when($request->filled('q'), function ($q) use ($request): void {
                $term = '%'.$request->string('q').'%';
                $q->where(function ($inner) use ($term): void {
                    $inner->where('po_number', 'like', $term)->orWhere('external_sp_no', 'like', $term);
                });
            });

        $this->applySort($query, $request, ['id', 'po_number', 'status', 'total_amount', 'created_at'], 'id');

        return $this->paginated($query->paginate($this->perPage($request)));
    }

    public function store(PurchaseOrderRequest $request): JsonResponse
    {
        $this->authorize('create', PurchaseOrder::class);

        $data = $request->validated();
        $this->ensureFacilityWritable($request, (int) $data['facility_id']);

        $order = $this->orders->create($request->user(), $data);

        AuditLogger::write('PO', 'po.created', $order, null, $order->toArray(), $order->po_number);

        return $this->created($order->load('items')->toArray());
    }

    public function show(PurchaseOrder $purchaseOrder): JsonResponse
    {
        $this->authorize('view', $purchaseOrder);

        return $this->ok($purchaseOrder->load(['items.drug', 'supplier', 'fundSource', 'facility', 'receipts'])->toArray());
    }

    public function update(PurchaseOrderRequest $request, PurchaseOrder $purchaseOrder): JsonResponse
    {
        $this->authorize('update', $purchaseOrder);

        if ($purchaseOrder->status !== 'draft') {
            return response()->json(['message' => 'Hanya PO draft yang bisa diubah.'], 422);
        }

        $before = $purchaseOrder->toArray();

        $updated = $this->orders->update($purchaseOrder, $request->validated());

        AuditLogger::write('PO', 'po.updated', $updated, $before, $updated->toArray(), $updated->po_number);

        return $this->ok($updated->load('items')->toArray());
    }

    public function submit(PurchaseOrder $purchaseOrder): JsonResponse
    {
        $this->authorize('update', $purchaseOrder);

        $order = $this->orders->submit($purchaseOrder);

        AuditLogger::write('PO', 'po.submitted', $order, null, ['status' => $order->status], $order->po_number);

        app(NotificationDispatcher::class)->notifyApprovers(
            $order,
            'purchase_order.approve',
            (int) $order->facility_id,
            'notifications.approval.po_submitted',
            'notifications.approval.po_submitted_body',
            ['ref' => $order->po_number],
            route('procurement.purchase-orders.show', $order),
            $order->created_by,
        );

        return $this->ok($order->toArray());
    }

    public function approve(PurchaseOrder $purchaseOrder): JsonResponse
    {
        $this->authorize('approve', $purchaseOrder);

        $order = $this->orders->approve($purchaseOrder, request()->user());

        AuditLogger::write('PO', 'po.approved', $order, null, ['status' => $order->status], $order->po_number);

        if ($order->created_by) {
            app(NotificationDispatcher::class)->notifyUser(
                (int) $order->created_by,
                'notifications.approval.po_approved',
                'notifications.approval.po_approved_body',
                ['ref' => $order->po_number],
                route('procurement.purchase-orders.show', $order),
                'success',
                'approval',
                $order,
            );
        }

        return $this->ok($order->toArray());
    }

    public function reject(Request $request, PurchaseOrder $purchaseOrder): JsonResponse
    {
        $this->authorize('approve', $purchaseOrder);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $order = $this->orders->reject($purchaseOrder, $request->user(), (string) $validated['reason']);

        AuditLogger::write('PO', 'po.rejected', $order, null, [
            'status' => $order->status,
            'rejection_note' => $order->rejection_note,
        ], $order->po_number);

        if ($order->created_by) {
            app(NotificationDispatcher::class)->notifyUser(
                (int) $order->created_by,
                'notifications.approval.po_rejected',
                'notifications.approval.po_rejected_body',
                ['ref' => $order->po_number],
                route('procurement.purchase-orders.show', $order),
                'warning',
                'approval',
                $order,
            );
        }

        return $this->ok($order->toArray());
    }

    public function cancel(PurchaseOrder $purchaseOrder): JsonResponse
    {
        $this->authorize('update', $purchaseOrder);

        $order = $this->orders->cancel($purchaseOrder);

        AuditLogger::write('PO', 'po.cancelled', $order, null, ['status' => $order->status], $order->po_number);

        return $this->ok($order->toArray());
    }

    public function destroy(PurchaseOrder $purchaseOrder): JsonResponse
    {
        $this->authorize('delete', $purchaseOrder);

        if ($purchaseOrder->status !== 'draft') {
            return response()->json(['message' => 'PO non-draft tidak dihapus; gunakan cancel.'], 422);
        }

        if ($purchaseOrder->receipts()->exists()) {
            return response()->json(['message' => 'PO yang sudah memiliki penerimaan tidak bisa dihapus.'], 422);
        }

        $before = $purchaseOrder->toArray();
        $purchaseOrder->delete();

        AuditLogger::write('PO', 'po.deleted', $purchaseOrder, $before, null, $before['po_number'] ?? null);

        return $this->ok(['message' => 'PO draft dihapus.']);
    }

    private function ensureFacilityWritable(Request $request, int $facilityId): void
    {
        abort_unless((new FacilityAccess($request->user()))->canWrite($facilityId), 403, 'Tidak berwenang pada fasilitas ini.');
    }
}
