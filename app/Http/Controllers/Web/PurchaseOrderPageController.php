<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Budget;
use App\Models\Drug;
use App\Models\Facility;
use App\Models\FundSource;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Support\FacilityAccess;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman pengadaan (PO). Daftar & detail memakai API/DB yang sudah ada;
 * form buat/ubah mendapat opsi select dari controller agar tetap ringkas.
 */
class PurchaseOrderPageController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): View
    {
        $this->authorize('viewAny', PurchaseOrder::class);

        return view('pages.procurement.purchase-orders.index', [
            'canCreate' => $request->user()->can('create', PurchaseOrder::class),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', PurchaseOrder::class);

        return view('pages.procurement.purchase-orders.form', $this->formData($request) + [
            'order' => null,
        ]);
    }

    public function show(Request $request, PurchaseOrder $purchase_order): View
    {
        $this->authorize('view', $purchase_order);

        $purchase_order->load([
            'items.drug',
            'items.packaging',
            'supplier',
            'fundSource',
            'facility',
            'receipts',
            'creator:id,name',
            'approver:id,name',
        ]);

        $user = $request->user();

        $budget = $user->can('viewAny', Budget::class)
            ? Budget::query()
                ->where('year', (int) now()->year)
                ->where('facility_id', $purchase_order->facility_id)
                ->where('fund_source_id', $purchase_order->fund_source_id)
                ->first()
            : null;

        return view('pages.procurement.purchase-orders.show', [
            'order' => $purchase_order,
            'budget' => $budget,
            'canUpdate' => $user->can('update', $purchase_order),
            'canApprove' => $user->can('approve', $purchase_order),
            'canDelete' => $purchase_order->status === 'draft' && $user->can('delete', $purchase_order),
            'isMaker' => (int) $purchase_order->created_by === (int) $user->getKey(),
        ]);
    }

    public function edit(Request $request, PurchaseOrder $purchase_order): View
    {
        $this->authorize('update', $purchase_order);

        abort_unless(
            $purchase_order->status === 'draft',
            403,
            'Hanya PO berstatus draft yang bisa diubah.',
        );

        $purchase_order->load('items');

        return view('pages.procurement.purchase-orders.form', $this->formData($request) + [
            'order' => $purchase_order,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Request $request): array
    {
        $user = $request->user();
        $access = new FacilityAccess($user);

        $facilities = Facility::query()
            ->whereIn('id', $access->visibleFacilityIds())
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'type', 'is_blud'])
            ->filter(fn (Facility $facility): bool => $access->canWrite((int) $facility->getKey()))
            ->values();

        return [
            'facilities' => $facilities,
            'fundSources' => FundSource::query()
                ->where('is_active', true)
                ->orderBy('code')
                ->get(['id', 'code', 'name', 'tipe_penyaluran']),
            'suppliers' => Supplier::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name']),
            'drugs' => Drug::query()
                ->where('is_active', true)
                ->orderBy('generic_name')
                ->get(['id', 'generic_name', 'strength', 'dosage_form', 'ucum_unit', 'kfa_poak_code']),
            'year' => (int) now()->year,
        ];
    }
}
