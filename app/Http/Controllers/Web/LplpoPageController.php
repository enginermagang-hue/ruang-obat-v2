<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Facility;
use App\Models\LplpoReport;
use App\Support\FacilityAccess;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Halaman LPLPO: generate dari ledger, tampilkan sheet + sub-unit,
 * ajukan, dan setujui dengan jumlah pemberian.
 */
class LplpoPageController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): View
    {
        $this->authorize('viewAny', LplpoReport::class);

        return view('pages.planning.lplpo.index', [
            'canCreate' => $request->user()->can('create', LplpoReport::class),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', LplpoReport::class);

        return view('pages.planning.lplpo.form', [
            'facilities' => $this->writableFacilities($request),
            'today' => now()->format('Y-m'),
        ]);
    }

    public function show(Request $request, LplpoReport $lplpo_report): View
    {
        $this->authorize('view', $lplpo_report);

        $lplpo_report->load([
            'lines.drug',
            'subUnits',
            'facility',
            'generator:id,name',
            'approver:id,name',
        ]);

        $user = $request->user();
        $isMaker = (int) $lplpo_report->generated_by === (int) $user->getKey();
        $isDraft = $lplpo_report->status === 'draft';
        $canApprove = $lplpo_report->status === 'submitted'
            && ! $isMaker
            && $user->can('approve', $lplpo_report);

        return view('pages.planning.lplpo.show', [
            'report' => $lplpo_report,
            'isMaker' => $isMaker,
            'canSubmit' => $isDraft && $user->can('update', $lplpo_report),
            'canApprove' => $canApprove,
            'showGranted' => $canApprove || $lplpo_report->status === 'approved',
        ]);
    }

    /**
     * @return Collection<int, Facility>
     */
    private function writableFacilities(Request $request): Collection
    {
        $access = new FacilityAccess($request->user());

        return Facility::query()
            ->whereIn('id', $access->visibleFacilityIds())
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'type'])
            ->filter(fn (Facility $facility): bool => $access->canWrite((int) $facility->getKey()))
            ->values();
    }
}
