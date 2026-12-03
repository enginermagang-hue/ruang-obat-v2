<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Drug;
use App\Models\Facility;
use App\Models\FundSource;
use App\Models\PurchaseOrder;
use App\Models\Receipt;
use App\Models\Supplier;
use App\Support\FacilityAccess;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Halaman penerimaan gudang. API `receipts` sudah menyediakan daftar, detail,
 * dan posting; controller ini hanya menyiapkan opsi form dan otorisasi.
 */
class ReceiptPageController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Receipt::class);

        return view('pages.procurement.receipts.index', [
            'canCreate' => $request->user()->can('create', Receipt::class),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Receipt::class);

        $user = $request->user();
        $access = new FacilityAccess($user);

        $facilities = $this->writableFacilities($access);

        return view('pages.procurement.receipts.form', [
            'facilities' => $facilities,
            'fundSources' => FundSource::query()
                ->where('is_active', true)
                ->orderBy('code')
                ->get(['id', 'code', 'name']),
            'suppliers' => Supplier::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name']),
            'drugs' => Drug::query()
                ->where('is_active', true)
                ->orderBy('generic_name')
                ->get(['id', 'generic_name', 'strength', 'dosage_form']),
            'orders' => $this->receivableOrders($facilities),
            'today' => now()->toDateString(),
        ]);
    }

    public function show(Request $request, Receipt $receipt): View
    {
        $this->authorize('view', $receipt);

        $receipt->load([
            'items.drug',
            'items.fundSource',
            'supplier',
            'facility',
            'purchaseOrder',
            'creator:id,name',
            'verifier:id,name',
            'voider:id,name',
        ]);

        $user = $request->user();
        $isMaker = (int) $receipt->created_by === (int) $user->getKey();

        return view('pages.procurement.receipts.show', [
            'receipt' => $receipt,
            'canVerify' => $receipt->status === 'draft'
                && ! $isMaker
                && $user->can('verify', $receipt),
            'canVoid' => $receipt->status === 'posted' && $user->can('void', $receipt),
            'canDelete' => $receipt->status === 'draft' && $user->can('delete', $receipt),
            'isMaker' => $isMaker,
            'damagedCount' => $receipt->items->where('condition', 'damaged')->count(),
        ]);
    }

    /**
     * @return Collection<int, Facility>
     */
    private function writableFacilities(FacilityAccess $access): Collection
    {
        return Facility::query()
            ->whereIn('id', $access->visibleFacilityIds())
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'type', 'is_blud'])
            ->filter(fn (Facility $facility): bool => $access->canWrite((int) $facility->getKey()))
            ->values();
    }

    /**
     * PO yang masih bisa diterima, dipakai untuk prefill baris penerimaan.
     *
     * @param  Collection<int, Facility>  $facilities
     * @return array<int, array<string, mixed>>
     */
    private function receivableOrders(Collection $facilities): array
    {
        return PurchaseOrder::query()
            ->with([
                'items:id,purchase_order_id,drug_id,packaging_id,qty_base,received_base,unit_price',
                'items.drug:id,generic_name,strength,dosage_form',
                'items.packaging:id,unit_name,qty_in_base',
                'supplier:id,name',
            ])
            ->whereIn('facility_id', $facilities->pluck('id'))
            ->whereIn('status', ['approved', 'partial'])
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->map(function (PurchaseOrder $order): array {
                $items = $order->items
                    ->filter(fn ($item): bool => (float) $item->qty_base - (float) $item->received_base > 0)
                    ->map(function ($item): array {
                        $factor = max(1.0, (float) data_get($item, 'packaging.qty_in_base', 1));
                        $remainingBase = max(0.0, (float) $item->qty_base - (float) $item->received_base);

                        return [
                            'po_item_id' => (int) $item->getKey(),
                            'drug_id' => (int) $item->drug_id,
                            'drug_label' => collect([
                                $item->drug?->generic_name,
                                $item->drug?->strength,
                                $item->drug?->dosage_form,
                            ])->filter()->join(' · '),
                            'packaging_id' => $item->packaging_id === null ? '' : (int) $item->packaging_id,
                            'qty_pack' => round($remainingBase / $factor, 4),
                            'qty_in_base' => $factor,
                            'unit_price' => (float) $item->unit_price,
                            'remaining_base' => $remainingBase,
                        ];
                    })
                    ->values()
                    ->all();

                return [
                    'id' => (int) $order->getKey(),
                    'label' => $order->po_number.' — '.($order->supplier->name ?? ''),
                    'facility_id' => (int) $order->facility_id,
                    'supplier_id' => (int) $order->supplier_id,
                    'fund_source_id' => (int) $order->fund_source_id,
                    'items' => $items,
                ];
            })
            ->filter(fn (array $order): bool => $order['items'] !== [])
            ->values()
            ->all();
    }
}
