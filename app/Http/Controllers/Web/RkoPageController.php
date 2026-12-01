<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Drug;
use App\Models\Facility;
use App\Models\Rko;
use App\Support\FacilityAccess;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Halaman RKO: susun otomatis/manual, ajukan, verifikasi/tolak, kirim.
 */
class RkoPageController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Rko::class);

        return view('pages.planning.rko.index', [
            'canCreate' => $request->user()->can('create', Rko::class),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Rko::class);

        $user = $request->user();
        $access = new FacilityAccess($user);

        /** @var Collection<int, Facility> $facilities */
        $facilities = Facility::query()
            ->whereIn('id', $access->visibleFacilityIds())
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'type', 'is_blud'])
            ->filter(fn (Facility $facility): bool => $access->canWrite((int) $facility->getKey()))
            ->values();

        return view('pages.planning.rko.form', [
            'facilities' => $facilities,
            'drugs' => Drug::query()
                ->where('is_active', true)
                ->orderBy('generic_name')
                ->get(['id', 'generic_name', 'strength', 'dosage_form', 'ucum_unit']),
            'year' => (int) now()->year,
        ]);
    }

    public function show(Request $request, Rko $rko): View
    {
        $this->authorize('view', $rko);

        $rko->load(['lines.drug', 'facility', 'creator:id,name', 'verifiedBy:id,name']);

        $user = $request->user();
        $isMaker = (int) $rko->created_by === (int) $user->getKey();

        return view('pages.planning.rko.show', [
            'rko' => $rko,
            'isMaker' => $isMaker,
            'canSubmit' => $rko->status === 'draft' && $user->can('update', $rko),
            'canVerify' => $rko->status === 'submitted' && ! $isMaker && $user->can('verify', $rko),
            'canSend' => $rko->status === 'verified' && $user->can('verify', $rko),
        ]);
    }
}
