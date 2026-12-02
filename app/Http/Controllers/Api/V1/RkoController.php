<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\RkoRequest;
use App\Models\Rko;
use App\Notifications\NotificationDispatcher;
use App\Services\Planning\RkoGenerator;
use App\Support\AuditLogger;
use App\Support\FacilityAccess;
use App\Support\FacilityQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * RKO selalu diajukan ke Dinas (Permenkes 5/2019) untuk semua tipe sumber dana.
 * Status: draft → submitted → verified/rejected → sent.
 */
class RkoController extends ApiController
{
    public function __construct(private readonly RkoGenerator $generator) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Rko::class);

        $query = FacilityQuery::apply(
            Rko::query()->with(['facility', 'creator:id,name'])->withCount('lines'),
            $request->user(),
        )
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('year'), fn ($q) => $q->where('year', (int) $request->query('year')))
            ->when($request->filled('q'), function ($q) use ($request): void {
                $term = '%'.$request->string('q')->trim().'%';
                $q->whereHas('facility', fn ($facility) => $facility->where('name', 'like', $term)
                    ->orWhere('code', 'like', $term));
            });

        $this->applySort($query, $request, ['id', 'year', 'status'], 'id');

        return $this->paginated($query->paginate($this->perPage($request)));
    }

    public function store(RkoRequest $request): JsonResponse
    {
        $this->authorize('create', Rko::class);

        $data = $request->validated();

        abort_unless(
            (new FacilityAccess($request->user()))->canWrite((int) $data['facility_id']),
            403,
            'Tidak berwenang menyusun RKO fasilitas ini.'
        );

        $rko = $this->generator->generate($request->user(), $data);

        AuditLogger::write('MASTER', 'rko.created', $rko, null, $rko->toArray());

        return $this->created($rko->load('lines.drug')->toArray());
    }

    public function show(Rko $rko): JsonResponse
    {
        $this->authorize('view', $rko);

        return $this->ok($rko->load(['lines.drug', 'facility', 'creator:id,name', 'verifiedBy'])->toArray());
    }

    public function submit(Rko $rko): JsonResponse
    {
        $this->authorize('update', $rko);

        if ($rko->status !== 'draft') {
            return response()->json(['message' => 'Hanya RKO draft yang bisa diajukan.'], 422);
        }

        $rko->forceFill(['status' => 'submitted', 'submitted_at' => now()])->save();

        AuditLogger::write('MASTER', 'rko.submitted', $rko, null, ['status' => 'submitted']);

        app(NotificationDispatcher::class)->notifyApprovers(
            $rko,
            'rko.verify',
            (int) $rko->facility_id,
            'notifications.approval.rko_submitted',
            'notifications.approval.rko_submitted_body',
            ['ref' => '#'.$rko->getKey()],
            route('planning.rko.show', $rko),
            $rko->created_by,
        );

        return $this->ok($rko->fresh()->toArray());
    }

    public function verify(Rko $rko, Request $request): JsonResponse
    {
        $this->authorize('verify', $rko);

        if ($rko->status !== 'submitted') {
            return response()->json(['message' => 'Hanya RKO submitted yang bisa diverifikasi.'], 422);
        }

        $rko->forceFill([
            'status' => 'verified',
            'verified_by' => $request->user()->getKey(),
            'verified_at' => now(),
        ])->save();

        AuditLogger::write('MASTER', 'rko.verified', $rko, null, ['status' => 'verified']);

        $this->notifyCreator($rko, 'rko_verified', 'success');

        return $this->ok($rko->fresh()->toArray());
    }

    public function reject(Rko $rko, Request $request): JsonResponse
    {
        $this->authorize('verify', $rko);

        $note = trim((string) $request->input('rejection_note'));

        if ($note === '') {
            throw ValidationException::withMessages(['rejection_note' => 'Alasan penolakan wajib diisi.']);
        }

        if ($rko->status !== 'submitted') {
            return response()->json(['message' => 'Hanya RKO submitted yang bisa ditolak.'], 422);
        }

        $rko->forceFill([
            'status' => 'rejected',
            'verified_by' => $request->user()->getKey(),
            'verified_at' => now(),
            'rejection_note' => $note,
        ])->save();

        AuditLogger::write('MASTER', 'rko.rejected', $rko, null, ['status' => 'rejected', 'note' => $note]);

        $this->notifyCreator($rko, 'rko_rejected', 'warning');

        return $this->ok($rko->fresh()->toArray());
    }

    public function send(Rko $rko): JsonResponse
    {
        $this->authorize('verify', $rko);

        if ($rko->status !== 'verified') {
            return response()->json(['message' => 'RKO harus terverifikasi sebelum dikirim ke e-Monev.'], 422);
        }

        $rko->forceFill(['status' => 'sent'])->save();

        AuditLogger::write('MASTER', 'rko.sent', $rko, null, ['status' => 'sent']);

        return $this->ok($rko->fresh()->toArray());
    }

    private function notifyCreator(Rko $rko, string $key, string $level): void
    {
        if (! $rko->created_by) {
            return;
        }

        app(NotificationDispatcher::class)->notifyUser(
            (int) $rko->created_by,
            'notifications.approval.'.$key,
            'notifications.approval.'.$key.'_body',
            ['ref' => '#'.$rko->getKey()],
            route('planning.rko.show', $rko),
            $level,
            'approval',
            $rko,
        );
    }
}
