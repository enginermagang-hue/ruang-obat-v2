<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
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
 * Halaman permintaan ke induk. API `stock-requests` sudah menyediakan daftar,
 * detail, ajukan, setujui, tolak, dan hapus draft; controller ini hanya
 * menyiapkan opsi form dan otorisasi.
 */
class StockRequestPageController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): View
    {
        $this->authorize('viewAny', StockRequest::class);

        return view('pages.distribution.requests.index', [
            'canCreate' => $request->user()->can('create', StockRequest::class),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', StockRequest::class);

        return view('pages.distribution.requests.form', $this->formData($request) + [
            'stockRequest' => null,
        ]);
    }

    public function show(Request $request, StockRequest $stock_request): View
    {
        $this->authorize('view', $stock_request);

        $stock_request->load([
            'items.drug',
            'facility',
            'parentFacility',
            'fundSource',
            'creator:id,name',
            'approver:id,name',
        ]);

        $user = $request->user();
        $isMaker = (int) $stock_request->created_by === (int) $user->getKey();
        $isDraft = $stock_request->status === 'draft';

        return view('pages.distribution.requests.show', [
            'stockRequest' => $stock_request,
            'isMaker' => $isMaker,
            'canUpdate' => $isDraft && $user->can('update', $stock_request),
            'canDelete' => $isDraft && $user->can('delete', $stock_request),
            'canSubmit' => $isDraft && $user->can('update', $stock_request),
            'canApprove' => $stock_request->status === 'submitted'
                && ! $isMaker
                && $user->can('approve', $stock_request),
        ]);
    }

    public function edit(Request $request, StockRequest $stock_request): View
    {
        $this->authorize('update', $stock_request);

        abort_unless(
            $stock_request->status === 'draft',
            403,
            __('distribution.errors.draft_only'),
        );

        $stock_request->load('items');

        return view('pages.distribution.requests.form', $this->formData($request) + [
            'stockRequest' => $stock_request,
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
            ->with('parent:id,code,name')
            ->whereIn('id', $access->visibleFacilityIds())
            ->where('is_active', true)
            ->whereNotNull('parent_id')
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'type', 'parent_id'])
            ->filter(fn (Facility $facility): bool => $access->canWrite((int) $facility->getKey()))
            ->values();

        return [
            'facilities' => $facilities,
            'today' => now()->startOfMonth()->toDateString(),
            'fundSources' => FundSource::query()
                ->where('is_active', true)
                ->where('tipe_penyaluran', 'VIA_IFK')
                ->orderBy('code')
                ->get(['id', 'code', 'name']),
            'drugs' => Drug::query()
                ->where('is_active', true)
                ->orderBy('generic_name')
                ->get(['id', 'generic_name', 'strength', 'dosage_form', 'ucum_unit']),
        ];
    }
}
