<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Drug;
use App\Models\Facility;
use App\Models\Usage;
use App\Support\FacilityAccess;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Halaman pemakaian obat. Pencatatan memakai endpoint batch agar beberapa
 * baris tersimpan dalam satu transaksi.
 */
class UsagePageController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Usage::class);

        return view('pages.inventory.usages.index', [
            'canCreate' => $request->user()->can('create', Usage::class),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Usage::class);

        $user = $request->user();
        $access = new FacilityAccess($user);

        /** @var Collection<int, Facility> $facilities */
        $facilities = Facility::query()
            ->whereIn('id', $access->visibleFacilityIds())
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'type'])
            ->filter(fn (Facility $facility): bool => $access->canWrite((int) $facility->getKey()))
            ->values();

        return view('pages.inventory.usages.form', [
            'facilities' => $facilities,
            'drugs' => Drug::query()
                ->where('is_active', true)
                ->orderBy('generic_name')
                ->get(['id', 'generic_name', 'strength', 'dosage_form', 'ucum_unit']),
            'today' => now()->toDateString(),
        ]);
    }

    public function show(Request $request, Usage $usage): View
    {
        $this->authorize('view', $usage);

        $usage->load(['facility', 'drug', 'stockLot', 'fundSource', 'creator:id,name', 'voider:id,name']);

        $user = $request->user();

        return view('pages.inventory.usages.show', [
            'usage' => $usage,
            'canVoid' => $usage->voided_at === null && $user->can('void', $usage),
        ]);
    }
}
