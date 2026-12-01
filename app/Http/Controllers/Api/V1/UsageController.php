<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\FacilityScope;
use App\Http\Requests\UsageBatchRequest;
use App\Http\Requests\UsageRequest;
use App\Http\Requests\VoidUsageRequest;
use App\Models\Facility;
use App\Models\Usage;
use App\Models\User;
use App\Services\Inventory\UsageRecorder;
use App\Support\AuditLogger;
use App\Support\FacilityAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UsageController extends ApiController
{
    public function __construct(private readonly UsageRecorder $recorder) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Usage::class);

        /** @var User $user */
        $user = $request->user();
        $access = new FacilityAccess($user);

        $query = Usage::query()
            ->with(['facility', 'drug', 'fundSource', 'creator:id,name'])
            ->when($access->scope() !== FacilityScope::ALL, fn ($q) => $q->where('facility_id', $user->facility_id))
            ->when($request->filled('drug_id'), fn ($q) => $q->where('drug_id', (int) $request->query('drug_id')))
            ->when($request->filled('activity_type'), fn ($q) => $q->where('activity_type', $request->string('activity_type')))
            ->when($request->filled('voided'), function ($q) use ($request): void {
                $request->boolean('voided')
                    ? $q->whereNotNull('voided_at')
                    : $q->whereNull('voided_at');
            })
            ->when($request->filled('q'), function ($q) use ($request): void {
                $term = '%'.$request->string('q')->trim().'%';
                $q->whereHas('drug', function ($drug) use ($term): void {
                    $drug->where('generic_name', 'like', $term)
                        ->orWhere('brand_name', 'like', $term);
                });
            })
            ->when($request->filled('from'), fn ($q) => $q->whereDate('used_at', '>=', (string) $request->query('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('used_at', '<=', (string) $request->query('to')));

        $this->applySort($query, $request, ['id', 'used_at', 'qty_base'], 'used_at');

        return $this->paginated($query->paginate($this->perPage($request)));
    }

    public function store(UsageRequest $request): JsonResponse
    {
        $this->authorize('create', Usage::class);

        $data = $request->validated();

        abort_unless(
            (new FacilityAccess($request->user()))->canWrite((int) $data['facility_id']),
            403,
            'Tidak berwenang mencatat pemakaian fasilitas ini.'
        );

        $this->assertActivityAllowed((int) $data['facility_id'], (string) $data['activity_type']);

        $usage = $this->recorder->record($request->user(), $data);

        AuditLogger::write('USAGE', 'usage.recorded', $usage, null, $usage->toArray());

        return $this->created($usage->load('drug')->toArray());
    }

    /**
     * Catat beberapa pemakaian sekaligus dalam satu transaksi (atomik).
     */
    public function batch(UsageBatchRequest $request): JsonResponse
    {
        $this->authorize('create', Usage::class);

        $data = $request->validated();
        $facilityId = (int) $data['facility_id'];
        $activity = (string) $data['activity_type'];
        $user = $request->user();

        abort_unless(
            (new FacilityAccess($user))->canWrite($facilityId),
            403,
            'Tidak berwenang mencatat pemakaian fasilitas ini.'
        );

        $this->assertActivityAllowed($facilityId, $activity);

        $usages = DB::transaction(function () use ($data, $facilityId, $activity, $user): array {
            $created = [];

            foreach ((array) $data['items'] as $item) {
                if (! is_array($item)) {
                    continue;
                }

                $usage = $this->recorder->record($user, [
                    'facility_id' => $facilityId,
                    'stock_lot_id' => (int) $item['stock_lot_id'],
                    'drug_id' => (int) $item['drug_id'],
                    'qty_base' => (float) $item['qty_base'],
                    'unit_label' => $item['unit_label'] ?? null,
                    'activity_type' => $activity,
                    'fund_source_id' => (int) $item['fund_source_id'],
                    'used_at' => $data['used_at'],
                ]);

                AuditLogger::write('USAGE', 'usage.recorded', $usage, null, $usage->toArray());

                $created[] = $usage->load('drug')->toArray();
            }

            return $created;
        });

        return response()->json(['data' => $usages], 201);
    }

    public function show(Usage $usage): JsonResponse
    {
        $this->authorize('view', $usage);

        return $this->ok($usage->load(['facility', 'drug', 'stockLot', 'fundSource', 'creator:id,name', 'voider:id,name'])->toArray());
    }

    /**
     * Void pemakaian: saldo dikembalikan ke lot asal, dokumen asli tetap utuh.
     */
    public function void(VoidUsageRequest $request, Usage $usage): JsonResponse
    {
        $this->authorize('void', $usage);

        $voided = $this->recorder->void($request->user(), $usage, (string) $request->validated()['reason']);

        AuditLogger::write('USAGE', 'usage.voided', $voided, null, [
            'voided_at' => $voided->voided_at,
            'reason' => $voided->void_reason,
        ]);

        return $this->ok($voided->load(['drug', 'voider:id,name'])->toArray());
    }

    private function assertActivityAllowed(int $facilityId, string $activity): void
    {
        $facility = Facility::query()->find($facilityId);

        if ($facility === null) {
            return;
        }

        $patientActivities = ['prescription', 'procedure', 'outreach'];

        abort_if(
            $facility->type === 'DINKES' && in_array($activity, $patientActivities, true),
            422,
            __('stock.usage.ifk_patient_forbidden'),
        );
    }
}
