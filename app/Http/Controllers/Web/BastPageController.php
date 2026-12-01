<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Bast;
use App\Models\Distribution;
use App\Support\FacilityAccess;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Halaman BAST. Form penerimaan memakai komponen `receive-check` yang sudah
 * menangani qty penuh/parsial, selisih, dan alasan susut-kirim.
 */
class BastPageController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Bast::class);

        return view('pages.distribution.bast.index', [
            'canCreate' => $request->user()->can('create', Bast::class),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Bast::class);

        $user = $request->user();
        $access = new FacilityAccess($user);
        $selected = null;
        $distributionId = $request->integer('distribution');

        if ($distributionId > 0) {
            $selected = Distribution::query()->findOrFail($distributionId);

            abort_unless(
                $access->canWrite((int) $selected->to_facility_id),
                403,
                __('distribution.errors.not_destination'),
            );

            abort_if(
                $selected->bast()->exists(),
                422,
                __('distribution.errors.already_received'),
            );

            abort_unless(
                in_array($selected->status, ['in_transit', 'issued'], true),
                422,
                __('distribution.errors.not_in_transit'),
            );
        }

        return view('pages.distribution.bast.create', [
            'selected' => $selected,
            'candidates' => $selected === null ? $this->candidates($access) : collect(),
        ]);
    }

    public function show(Request $request, Bast $bast): View
    {
        $this->authorize('view', $bast);

        $bast->load([
            'distribution.items.drug',
            'distribution.fromFacility',
            'distribution.toFacility',
            'discrepancies',
            'receiver:id,name',
        ]);

        return view('pages.distribution.bast.show', [
            'bast' => $bast,
        ]);
    }

    /**
     * SBBK in-transit yang belum memiliki BAST untuk fasilitas pengguna.
     *
     * @return Collection<int, Distribution>
     */
    private function candidates(FacilityAccess $access): Collection
    {
        return Distribution::query()
            ->with(['fromFacility:id,code,name', 'toFacility:id,code,name', 'items'])
            ->whereIn('to_facility_id', $access->visibleFacilityIds())
            ->whereIn('status', ['in_transit', 'issued'])
            ->whereDoesntHave('bast')
            ->orderBy('issued_at')
            ->limit(50)
            ->get()
            ->filter(fn (Distribution $distribution): bool => $access->canWrite((int) $distribution->to_facility_id))
            ->values();
    }
}
