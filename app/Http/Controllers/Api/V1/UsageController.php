<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\UsageRequest;
use App\Models\Usage;
use App\Services\Inventory\UsageRecorder;
use App\Support\AuditLogger;
use App\Support\FacilityAccess;
use App\Support\FacilityQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UsageController extends ApiController
{
    public function __construct(private readonly UsageRecorder $recorder) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Usage::class);

        $query = FacilityQuery::apply(Usage::query()->with(['facility', 'drug', 'fundSource']), $request->user())
            ->when($request->filled('drug_id'), fn ($q) => $q->where('drug_id', (int) $request->query('drug_id')))
            ->when($request->filled('activity_type'), fn ($q) => $q->where('activity_type', $request->string('activity_type')))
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

        $usage = $this->recorder->record($request->user(), $data);

        AuditLogger::write('USAGE', 'usage.recorded', $usage, null, $usage->toArray());

        return $this->created($usage->load('drug')->toArray());
    }

    public function show(Usage $usage): JsonResponse
    {
        $this->authorize('view', $usage);

        return $this->ok($usage->load(['drug', 'stockLot', 'fundSource'])->toArray());
    }
}
