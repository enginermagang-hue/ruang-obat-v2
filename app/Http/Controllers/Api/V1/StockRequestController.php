<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\FacilityScope;
use App\Http\Requests\StockRequestRequest;
use App\Models\Facility;
use App\Models\FundSource;
use App\Models\StockRequest;
use App\Models\StockRequestItem;
use App\Notifications\NotificationDispatcher;
use App\Support\AuditLogger;
use App\Support\DocumentNumberGenerator;
use App\Support\FacilityAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Permintaan ke induk (FR-17): hanya sumber VIA_IFK; SELF_MANAGED diarahkan ke PO mandiri (BR-04).
 * Pustu→PKM, PKM/RS→IFK divalidasi lewat relasi parent_id.
 */
class StockRequestController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', StockRequest::class);

        $access = new FacilityAccess($request->user());
        $visible = $access->visibleFacilityIds();

        $query = StockRequest::query()
            ->with(['facility', 'parentFacility', 'fundSource'])
            ->withCount('items')
            ->when($access->scope() !== FacilityScope::ALL, function ($q) use ($visible): void {
                // Pemohon melihat permintaan miliknya; penyetuju (fasilitas induk)
                // harus tetap melihat permintaan yang ditujukan kepadanya.
                $q->where(function ($inner) use ($visible): void {
                    $inner->whereIn('facility_id', $visible)
                        ->orWhereIn('parent_facility_id', $visible);
                });
            })
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('request_type'), fn ($q) => $q->where('request_type', $request->string('request_type')))
            ->when($request->filled('q'), fn ($q) => $q->where('request_number', 'like', '%'.$request->string('q').'%'));

        $this->applySort($query, $request, ['id', 'request_number', 'period', 'status'], 'id');

        return $this->paginated($query->paginate($this->perPage($request)));
    }

    public function store(StockRequestRequest $request): JsonResponse
    {
        $this->authorize('create', StockRequest::class);

        $data = $request->validated();
        $facility = Facility::query()->findOrFail($data['facility_id']);

        abort_unless((new FacilityAccess($request->user()))->canWrite((int) $facility->getKey()), 403, 'Tidak berwenang pada fasilitas ini.');

        if ((int) $facility->parent_id !== (int) $data['parent_facility_id']) {
            return response()->json([
                'message' => 'Permintaan hanya boleh dikirim ke fasilitas induk langsung.',
            ], 422);
        }

        $fundSource = FundSource::query()->findOrFail($data['fund_source_id']);

        if ($fundSource->tipe_penyaluran !== 'VIA_IFK') {
            return response()->json([
                'message' => 'Sumber dana mandiri tidak memakai permintaan ke induk; buat PO mandiri (BR-04).',
            ], 422);
        }

        $stockRequest = DB::transaction(function () use ($data, $facility, $request): StockRequest {
            $stockRequest = StockRequest::query()->create([
                'facility_id' => $facility->getKey(),
                'parent_facility_id' => (int) $data['parent_facility_id'],
                'request_type' => $data['request_type'],
                'fund_source_id' => (int) $data['fund_source_id'],
                'request_number' => DocumentNumberGenerator::next((int) $facility->getKey(), 'REQ'),
                'period' => $data['period'],
                'status' => 'draft',
                'created_by' => $request->user()->getKey(),
            ]);

            foreach ((array) $data['items'] as $item) {
                if (! is_array($item)) {
                    continue;
                }

                StockRequestItem::query()->create([
                    'request_id' => $stockRequest->getKey(),
                    'drug_id' => (int) $item['drug_id'],
                    'qty_requested_base' => (float) $item['qty_requested_base'],
                    'notes' => $item['notes'] ?? null,
                ]);
            }

            return $stockRequest->refresh();
        });

        AuditLogger::write('DISTRIBUTION', 'stock_request.created', $stockRequest, null, $stockRequest->toArray(), $stockRequest->request_number);

        return $this->created($stockRequest->load('items')->toArray());
    }

    public function show(StockRequest $stockRequest): JsonResponse
    {
        $this->authorize('view', $stockRequest);

        return $this->ok($stockRequest->load(['items.drug', 'facility', 'parentFacility', 'fundSource'])->toArray());
    }

    /**
     * Ubah draft milik pembuat; item diganti seluruhnya agar konsisten dengan payload.
     */
    public function update(StockRequestRequest $request, StockRequest $stockRequest): JsonResponse
    {
        $this->authorize('update', $stockRequest);

        if ($stockRequest->status !== 'draft') {
            return response()->json(['message' => 'Hanya permintaan draft yang bisa diubah.'], 422);
        }

        $data = $request->validated();
        $facility = Facility::query()->findOrFail($data['facility_id']);

        abort_unless((new FacilityAccess($request->user()))->canWrite((int) $facility->getKey()), 403, 'Tidak berwenang pada fasilitas ini.');

        if ((int) $facility->parent_id !== (int) $data['parent_facility_id']) {
            return response()->json([
                'message' => 'Permintaan hanya boleh dikirim ke fasilitas induk langsung.',
            ], 422);
        }

        $fundSource = FundSource::query()->findOrFail($data['fund_source_id']);

        if ($fundSource->tipe_penyaluran !== 'VIA_IFK') {
            return response()->json([
                'message' => 'Sumber dana mandiri tidak memakai permintaan ke induk; buat PO mandiri (BR-04).',
            ], 422);
        }

        $before = $stockRequest->load('items')->toArray();

        DB::transaction(function () use ($stockRequest, $data): void {
            $stockRequest->forceFill([
                'facility_id' => (int) $data['facility_id'],
                'parent_facility_id' => (int) $data['parent_facility_id'],
                'request_type' => $data['request_type'],
                'fund_source_id' => (int) $data['fund_source_id'],
                'period' => $data['period'],
            ])->save();

            $stockRequest->items()->delete();

            foreach ((array) $data['items'] as $item) {
                if (! is_array($item)) {
                    continue;
                }

                StockRequestItem::query()->create([
                    'request_id' => $stockRequest->getKey(),
                    'drug_id' => (int) $item['drug_id'],
                    'qty_requested_base' => (float) $item['qty_requested_base'],
                    'notes' => $item['notes'] ?? null,
                ]);
            }
        });

        $stockRequest->refresh()->load('items');

        AuditLogger::write('DISTRIBUTION', 'stock_request.updated', $stockRequest, $before, $stockRequest->toArray(), $stockRequest->request_number);

        return $this->ok($stockRequest->toArray());
    }

    public function submit(StockRequest $stockRequest): JsonResponse
    {
        $this->authorize('update', $stockRequest);

        if ($stockRequest->status !== 'draft') {
            return response()->json(['message' => 'Hanya permintaan draft yang bisa diajukan.'], 422);
        }

        $stockRequest->forceFill(['status' => 'submitted'])->save();

        AuditLogger::write('DISTRIBUTION', 'stock_request.submitted', $stockRequest, null, ['status' => 'submitted'], $stockRequest->request_number);

        app(NotificationDispatcher::class)->notifyApprovers(
            $stockRequest,
            'stock_request.approve',
            (int) $stockRequest->parent_facility_id,
            'notifications.approval.request_submitted',
            'notifications.approval.request_submitted_body',
            ['ref' => $stockRequest->request_number],
            route('distribution.requests.show', $stockRequest),
            $stockRequest->created_by,
        );

        return $this->ok($stockRequest->toArray());
    }

    public function approve(StockRequest $stockRequest): JsonResponse
    {
        $this->authorize('approve', $stockRequest);

        if ($stockRequest->status !== 'submitted') {
            return response()->json(['message' => 'Hanya permintaan submitted yang bisa disetujui.'], 422);
        }

        // Penyetuju harus berwenang pada fasilitas induk (penerima permintaan).
        abort_unless(
            (new FacilityAccess(request()->user()))->canWrite((int) $stockRequest->parent_facility_id),
            403,
            'Tidak berwenang menyetujui permintaan fasilitas ini.'
        );

        DB::transaction(function () use ($stockRequest): void {
            $stockRequest->forceFill([
                'status' => 'approved',
                'approved_by' => request()->user()->getKey(),
            ])->save();

            // Persetujuan penuh: jumlah disetujui mengikuti jumlah diminta.
            // Partial approval belum didukung (lihat ROADMAP Gelombang 10f).
            $stockRequest->items()->update([
                'qty_approved_base' => DB::raw('qty_requested_base'),
            ]);
        });

        AuditLogger::write('DISTRIBUTION', 'stock_request.approved', $stockRequest, null, ['status' => 'approved'], $stockRequest->request_number);

        $this->notifyRequester($stockRequest, 'request_approved');

        return $this->ok($stockRequest->toArray());
    }

    public function reject(StockRequest $stockRequest): JsonResponse
    {
        $this->authorize('approve', $stockRequest);

        if ($stockRequest->status !== 'submitted') {
            return response()->json(['message' => 'Hanya permintaan submitted yang bisa ditolak.'], 422);
        }

        $stockRequest->forceFill([
            'status' => 'rejected',
            'approved_by' => request()->user()->getKey(),
        ])->save();

        AuditLogger::write('DISTRIBUTION', 'stock_request.rejected', $stockRequest, null, ['status' => 'rejected'], $stockRequest->request_number);

        $this->notifyRequester($stockRequest, 'request_rejected');

        return $this->ok($stockRequest->toArray());
    }

    /**
     * Hapus draft milik pembuat sendiri (PRD §4.B legenda D).
     */
    public function destroy(StockRequest $stockRequest): JsonResponse
    {
        $this->authorize('delete', $stockRequest);

        if ($stockRequest->status !== 'draft') {
            return response()->json(['message' => 'Hanya permintaan draft yang bisa dihapus; gunakan reject/cancel.'], 422);
        }

        $before = $stockRequest->load('items')->toArray();
        $stockRequest->delete();

        AuditLogger::write('DISTRIBUTION', 'stock_request.deleted', $stockRequest, $before, null, $before['request_number'] ?? null);

        return $this->ok(['message' => 'Permintaan draft dihapus.']);
    }

    private function notifyRequester(StockRequest $stockRequest, string $key): void
    {
        if (! $stockRequest->created_by) {
            return;
        }

        app(NotificationDispatcher::class)->notifyUser(
            (int) $stockRequest->created_by,
            'notifications.approval.'.$key,
            'notifications.approval.'.$key.'_body',
            ['ref' => $stockRequest->request_number],
            route('distribution.requests.show', $stockRequest),
            $key === 'request_rejected' ? 'warning' : 'success',
            'approval',
            $stockRequest,
        );
    }
}
