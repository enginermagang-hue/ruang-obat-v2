<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Bast;
use App\Models\Distribution;
use App\Models\Drug;
use App\Models\Facility;
use App\Models\FundSource;
use App\Models\StockRequest;
use App\Support\FacilityAccess;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Halaman SBBK/distribusi. Penerbitan memakai `DistributionIssuer` lewat API,
 * sehingga stok keluar, In-Transit, dan ledger tetap satu transaksi.
 */
class DistributionPageController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Distribution::class);

        return view('pages.distribution.sbbk.index', [
            'inTransit' => false,
            'canCreate' => $request->user()->can('create', Distribution::class),
        ]);
    }

    public function inTransit(Request $request): View
    {
        $this->authorize('viewAny', Distribution::class);

        return view('pages.distribution.sbbk.index', [
            'inTransit' => true,
            'canCreate' => false,
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Distribution::class);

        $user = $request->user();
        $access = new FacilityAccess($user);

        /** @var Collection<int, Facility> $fromFacilities */
        $fromFacilities = Facility::query()
            ->whereIn('id', $access->visibleFacilityIds())
            ->where('is_active', true)
            ->withCount('children')
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'type'])
            ->filter(fn (Facility $facility): bool => $access->canWrite((int) $facility->getKey(), allowChildWrite: true))
            ->filter(fn (Facility $facility): bool => (int) $facility->children_count > 0)
            ->values();

        $facilityIds = $fromFacilities->pluck('id')->all();

        $destinations = Facility::query()
            ->whereIn('parent_id', $facilityIds)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'parent_id'])
            ->groupBy('parent_id')
            ->map(fn (Collection $children): array => $children
                ->map(fn (Facility $child): array => [
                    'value' => (int) $child->getKey(),
                    'label' => $child->code.' — '.$child->name,
                ])
                ->values()
                ->all())
            ->all();

        return view('pages.distribution.sbbk.form', [
            'fromFacilities' => $fromFacilities,
            'destinations' => $destinations,
            'fundSources' => FundSource::query()
                ->where('is_active', true)
                ->where('tipe_penyaluran', 'VIA_IFK')
                ->orderBy('code')
                ->get(['id', 'code', 'name']),
            'drugs' => Drug::query()
                ->where('is_active', true)
                ->orderBy('generic_name')
                ->get(['id', 'generic_name', 'strength', 'dosage_form', 'ucum_unit']),
            'requests' => $this->approvedRequests($facilityIds),
        ]);
    }

    public function show(Request $request, Distribution $distribution): View
    {
        $this->authorize('view', $distribution);

        $distribution->load([
            'items.drug',
            'fromFacility',
            'toFacility',
            'fundSource',
            'issuer:id,name',
            'request:id,request_number',
            'bast.discrepancies',
            'inTransit',
        ]);

        $user = $request->user();
        $access = new FacilityAccess($user);
        $bast = $distribution->bast;

        $canReceive = in_array($distribution->status, ['in_transit', 'issued'], true)
            && $bast === null
            && $access->canWrite((int) $distribution->to_facility_id)
            && $user->can('create', Bast::class);

        return view('pages.distribution.sbbk.show', [
            'distribution' => $distribution,
            'bast' => $bast,
            'canReceive' => $canReceive,
        ]);
    }

    /**
     * Permintaan disetujui yang bisa diterbitkan SBBK oleh fasilitas pengirim.
     *
     * @param  array<int, int>  $fromFacilityIds
     * @return array<int, array<string, mixed>>
     */
    private function approvedRequests(array $fromFacilityIds): array
    {
        if ($fromFacilityIds === []) {
            return [];
        }

        return StockRequest::query()
            ->with([
                'items.drug:id,generic_name,strength,dosage_form,ucum_unit',
                'facility:id,code,name',
                'parentFacility:id,code,name',
                'fundSource:id,code,name',
            ])
            ->whereIn('parent_facility_id', $fromFacilityIds)
            ->where('status', 'approved')
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->map(function (StockRequest $stockRequest): array {
                $items = $stockRequest->items
                    ->map(fn ($item): array => [
                        'drug_id' => (int) $item->drug_id,
                        'drug_label' => collect([
                            $item->drug?->generic_name,
                            $item->drug?->strength,
                            $item->drug?->dosage_form,
                        ])->filter()->join(' · '),
                        'qty_requested_base' => (float) $item->qty_requested_base,
                        'qty_approved_base' => (float) ($item->qty_approved_base ?? $item->qty_requested_base),
                        'unit' => $item->drug?->ucum_unit,
                    ])
                    ->values()
                    ->all();

                return [
                    'id' => (int) $stockRequest->getKey(),
                    'label' => $stockRequest->request_number
                        .' · '.($stockRequest->facility->name ?? '')
                        .' → '.($stockRequest->parentFacility->name ?? ''),
                    'from_facility_id' => (int) $stockRequest->parent_facility_id,
                    'to_facility_id' => (int) $stockRequest->facility_id,
                    'fund_source_id' => (int) $stockRequest->fund_source_id,
                    'items' => $items,
                ];
            })
            ->values()
            ->all();
    }
}
