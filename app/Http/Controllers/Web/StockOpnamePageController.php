<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Drug;
use App\Models\Facility;
use App\Models\StockOpname;
use App\Support\FacilityAccess;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Halaman stock opname: draft milik pembuat bisa diubah/dihapus, lalu
 * diajukan untuk disetujui fasilitas induk.
 */
class StockOpnamePageController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): View
    {
        $this->authorize('viewAny', StockOpname::class);

        return view('pages.inventory.opnames.index', [
            'canCreate' => $request->user()->can('create', StockOpname::class),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', StockOpname::class);

        return view('pages.inventory.opnames.form', $this->formData($request) + [
            'opname' => null,
        ]);
    }

    public function edit(Request $request, StockOpname $stock_opname): View
    {
        $this->authorize('update', $stock_opname);

        abort_unless(
            $stock_opname->status === 'draft',
            403,
            __('inventory.opnames.show.draft_note'),
        );

        $stock_opname->load('lines.stockLot.drug');

        return view('pages.inventory.opnames.form', $this->formData($request) + [
            'opname' => $stock_opname,
        ]);
    }

    public function show(Request $request, StockOpname $stock_opname): View
    {
        $this->authorize('view', $stock_opname);

        $stock_opname->load([
            'lines.stockLot.drug',
            'facility',
            'creator:id,name',
            'approver:id,name',
        ]);

        $user = $request->user();
        $isMaker = (int) $stock_opname->created_by === (int) $user->getKey();
        $isDraft = $stock_opname->status === 'draft';

        return view('pages.inventory.opnames.show', [
            'opname' => $stock_opname,
            'isMaker' => $isMaker,
            'canEdit' => $isDraft && $user->can('update', $stock_opname),
            'canDelete' => $isDraft && $user->can('delete', $stock_opname),
            'canSubmit' => $isDraft && $user->can('update', $stock_opname),
            'canApprove' => $stock_opname->status === 'pending'
                && ! $isMaker
                && $user->can('approve', $stock_opname),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Request $request): array
    {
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

        return [
            'facilities' => $facilities,
            'drugs' => Drug::query()
                ->where('is_active', true)
                ->orderBy('generic_name')
                ->get(['id', 'generic_name', 'strength', 'dosage_form', 'ucum_unit']),
            'today' => now()->startOfMonth()->toDateString(),
        ];
    }
}
