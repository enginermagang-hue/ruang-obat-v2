<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\StockOpnameRequest;
use App\Models\StockOpname;
use App\Models\StockOpnameLine;
use App\Notifications\NotificationDispatcher;
use App\Services\Inventory\OpnameService;
use App\Services\Storage\AttachmentStore;
use App\Support\AuditLogger;
use App\Support\FacilityAccess;
use App\Support\FacilityQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StockOpnameController extends ApiController
{
    public function __construct(private readonly OpnameService $opnames) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', StockOpname::class);

        $query = FacilityQuery::apply(
            StockOpname::query()->with(['facility', 'creator:id,name'])->withCount('lines'),
            $request->user(),
        )
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('facility_id'), fn ($q) => $q->where('facility_id', (int) $request->query('facility_id')))
            ->when($request->filled('q'), function ($q) use ($request): void {
                $term = '%'.$request->string('q')->trim().'%';
                $q->whereHas('facility', fn ($facility) => $facility->where('name', 'like', $term)
                    ->orWhere('code', 'like', $term));
            });

        $this->applySort($query, $request, ['id', 'period', 'status'], 'id');

        return $this->paginated($query->paginate($this->perPage($request)));
    }

    public function store(StockOpnameRequest $request): JsonResponse
    {
        $this->authorize('create', StockOpname::class);

        $data = $request->validated();

        abort_unless(
            (new FacilityAccess($request->user()))->canWrite((int) $data['facility_id']),
            403,
            'Tidak berwenang membuat opname fasilitas ini.'
        );

        $storedPaths = [];
        $data['lines'] = $this->storePhotos((array) $data['lines'], $storedPaths);

        try {
            $opname = $this->opnames->create($request->user(), $data);
        } catch (\Throwable $exception) {
            $this->deletePhotos($storedPaths);

            throw $exception;
        }

        AuditLogger::write('OPNAME', 'opname.created', $opname, null, $opname->toArray());

        return $this->created($opname->load('lines')->toArray());
    }

    public function update(StockOpnameRequest $request, StockOpname $stockOpname): JsonResponse
    {
        $this->authorize('update', $stockOpname);

        abort_unless(
            $stockOpname->status === 'draft',
            422,
            'Hanya opname draft yang bisa diubah.',
        );

        $data = $request->validated();

        abort_unless(
            (new FacilityAccess($request->user()))->canWrite((int) $data['facility_id']),
            403,
            'Tidak berwenang mengubah opname fasilitas ini.'
        );

        $previousLines = $stockOpname->lines()->get()->keyBy('stock_lot_id');
        $previousPhotos = $previousLines->pluck('photo_path')->filter()->values()->all();
        $storedPaths = [];
        $data['lines'] = $this->storePhotos((array) $data['lines'], $storedPaths);

        // Pertahankan foto lama bila baris lot yang sama tidak diunggah ulang.
        foreach ($data['lines'] as $index => $line) {
            if (! is_array($line) || ! empty($line['photo_path'])) {
                continue;
            }

            $previous = $previousLines->get((int) ($line['stock_lot_id'] ?? 0));

            if ($previous?->photo_path !== null) {
                $data['lines'][$index]['photo_path'] = $previous->photo_path;
            }
        }

        try {
            $opname = $this->opnames->update($stockOpname, $data);
        } catch (\Throwable $exception) {
            $this->deletePhotos($storedPaths);

            throw $exception;
        }

        // Hanya foto yang benar-benar tidak dipakai lagi yang dihapus.
        $usedPhotos = collect($data['lines'])->pluck('photo_path')->filter()->all();
        $this->deletePhotos(array_values(array_diff($previousPhotos, $usedPhotos)));

        AuditLogger::write('OPNAME', 'opname.updated', $opname, null, ['status' => $opname->status]);

        return $this->ok($opname->load('lines')->toArray());
    }

    public function destroy(StockOpname $stockOpname): JsonResponse
    {
        $this->authorize('delete', $stockOpname);

        abort_unless(
            $stockOpname->status === 'draft',
            422,
            'Hanya opname draft yang bisa dihapus.',
        );

        $photos = $stockOpname->lines()->whereNotNull('photo_path')->pluck('photo_path')->all();
        $number = $stockOpname->getKey();

        $stockOpname->delete();
        $this->deletePhotos($photos);

        AuditLogger::write('OPNAME', 'opname.deleted', $stockOpname, null, null, 'OPN-'.str_pad((string) $number, 6, '0', STR_PAD_LEFT));

        return $this->ok(['message' => 'Opname draft dihapus.']);
    }

    public function show(Request $request, StockOpname $stockOpname): JsonResponse
    {
        $this->authorize('view', $stockOpname);

        return $this->ok($stockOpname->load([
            'lines.stockLot.drug',
            'facility',
            'creator:id,name',
            'approver:id,name',
        ])->toArray());
    }

    public function submit(StockOpname $stockOpname): JsonResponse
    {
        $this->authorize('update', $stockOpname);

        $opname = $this->opnames->submit($stockOpname);

        AuditLogger::write('OPNAME', 'opname.submitted', $opname, null, ['status' => $opname->status]);

        app(NotificationDispatcher::class)->notifyApprovers(
            $opname,
            'opname.approve',
            (int) $opname->facility_id,
            'notifications.approval.opname_submitted',
            'notifications.approval.opname_submitted_body',
            ['ref' => '#'.$opname->getKey()],
            route('inventory.opnames.show', $opname),
            $opname->created_by,
        );

        return $this->ok($opname->load('lines')->toArray());
    }

    public function approve(StockOpname $stockOpname): JsonResponse
    {
        $this->authorize('approve', $stockOpname);

        $opname = $this->opnames->approve($stockOpname, request()->user());

        AuditLogger::write('OPNAME', 'opname.approved', $opname, null, ['status' => $opname->status]);

        $this->notifyOpnameCreator($opname, 'opname_approved');

        return $this->ok($opname->load('lines')->toArray());
    }

    public function reject(StockOpname $stockOpname): JsonResponse
    {
        $this->authorize('approve', $stockOpname);

        $opname = $this->opnames->reject($stockOpname, request()->user());

        AuditLogger::write('OPNAME', 'opname.rejected', $opname, null, ['status' => $opname->status]);

        $this->notifyOpnameCreator($opname, 'opname_rejected');

        return $this->ok($opname->load('lines')->toArray());
    }

    private function notifyOpnameCreator(StockOpname $opname, string $key): void
    {
        if (! $opname->created_by) {
            return;
        }

        app(NotificationDispatcher::class)->notifyUser(
            (int) $opname->created_by,
            'notifications.approval.'.$key,
            'notifications.approval.'.$key.'_body',
            ['ref' => '#'.$opname->getKey()],
            route('inventory.opnames.show', $opname),
            $key === 'opname_rejected' ? 'warning' : 'success',
            'approval',
            $opname,
        );
    }

    /**
     * Unduh foto bukti opname dari disk privat.
     */
    public function photo(StockOpname $stockOpname, StockOpnameLine $line): StreamedResponse|JsonResponse
    {
        $this->authorize('view', $stockOpname);

        abort_unless((int) $line->opname_id === (int) $stockOpname->getKey(), 404);

        $extension = pathinfo((string) $line->photo_path, PATHINFO_EXTENSION);
        $filename = 'OPNAME-'.$stockOpname->getKey().'-LINE-'.$line->getKey()
            .($extension !== '' ? '.'.$extension : '');

        $response = AttachmentStore::download($line->photo_path, $filename);

        if ($response === null) {
            return response()->json(['message' => __('distribution.storage.missing')], 404);
        }

        return $response;
    }

    /**
     * @param  array<int, mixed>  $lines
     * @param  array<int, string>  $stored
     * @return array<int, mixed>
     */
    private function storePhotos(array $lines, array &$stored): array
    {
        foreach ($lines as $index => $line) {
            if (! is_array($line)) {
                continue;
            }

            $photo = $line['photo'] ?? null;

            if ($photo instanceof UploadedFile) {
                $path = AttachmentStore::put($photo, 'attachments/opname');
                $lines[$index]['photo_path'] = $path;
                $stored[] = $path;
            }

            unset($lines[$index]['photo']);
        }

        return $lines;
    }

    /**
     * @param  array<int, string>  $paths
     */
    private function deletePhotos(array $paths): void
    {
        foreach ($paths as $path) {
            AttachmentStore::delete($path);
        }
    }
}
