<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Budget;
use App\Models\Drug;
use App\Models\Facility;
use App\Models\FundSource;
use App\Models\Supplier;
use App\Support\FacilityAccess;
use App\Support\FacilityQuery;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman master data. Data tabel tetap dari `/api/v1`; controller hanya
 * menjaga otorisasi halaman dan menyiapkan opsi select yang kecil.
 */
class MasterDataPageController extends Controller
{
    use AuthorizesRequests;

    public function drugs(Request $request): View
    {
        $this->authorize('viewAny', Drug::class);

        return view('pages.master.drugs', [
            'canManage' => $request->user()->can('create', Drug::class),
            'canDelete' => $request->user()->can('delete', new Drug),
            'canExport' => $request->user()->can('viewAny', Drug::class),
            'canImport' => $request->user()->can('create', Drug::class)
                && $request->user()->can('update', new Drug),
            'categories' => Drug::query()->categories()->pluck('category')->all(),
        ]);
    }

    public function suppliers(Request $request): View
    {
        $this->authorize('viewAny', Supplier::class);

        return view('pages.master.suppliers', [
            'canManage' => $request->user()->can('create', Supplier::class),
            'canDelete' => $request->user()->can('delete', new Supplier),
            'canExport' => $request->user()->can('viewAny', Supplier::class),
            'canImport' => $request->user()->can('create', Supplier::class)
                && $request->user()->can('update', new Supplier),
        ]);
    }

    public function fundSources(Request $request): View
    {
        $this->authorize('viewAny', FundSource::class);

        $user = $request->user();
        $facilityIds = (new FacilityAccess($user))->visibleFacilityIds();

        $pagus = [];

        if ($user->can('viewAny', Budget::class)) {
            $query = FacilityQuery::apply(
                Budget::query()->with(['fundSource:id,code,name'])->where('year', (int) now()->year),
                $user,
            );

            $pagus = $query
                ->orderBy('fund_source_id')
                ->get()
                ->map(fn (Budget $budget): array => [
                    'id' => (int) $budget->getKey(),
                    'fund_source' => $budget->fundSource?->name,
                    'pagu' => (float) $budget->pagu,
                    'committed' => (float) $budget->committed,
                    'actual' => (float) $budget->actual,
                    'year' => (int) $budget->year,
                ])
                ->all();
        }

        return view('pages.master.fund-sources', [
            'canManage' => $user->can('create', FundSource::class),
            'canDeleteFundSource' => $user->can('delete', new FundSource),
            'canManageBudget' => $user->can('create', Budget::class),
            'canDeleteBudget' => $user->can('delete', new Budget),
            'pagus' => $pagus,
            'facilities' => Facility::query()
                ->whereIn('id', $facilityIds)
                ->orderBy('name')
                ->get(['id', 'code', 'name']),
            'fundSources' => FundSource::query()->orderBy('code')->get(['id', 'code', 'name']),
        ]);
    }

    public function facilities(Request $request): View
    {
        $this->authorize('viewAny', Facility::class);

        $user = $request->user();

        return view('pages.master.facilities', [
            'canManage' => $user->can('create', Facility::class),
            'canDelete' => $user->can('delete', new Facility),
            'parents' => Facility::query()->orderBy('name')->get(['id', 'code', 'name']),
        ]);
    }
}
