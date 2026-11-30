<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\BudgetRequest;
use App\Models\Budget;
use App\Support\AuditLogger;
use App\Support\FacilityAccess;
use App\Support\FacilityQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BudgetController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Budget::class);

        $query = FacilityQuery::apply(Budget::query()->with(['facility', 'fundSource']), $request->user())
            ->when($request->filled('q'), fn ($q) => $q->whereHas('fundSource', fn ($inner) => $inner->where('name', 'like', '%'.$request->string('q').'%')))
            ->when($request->filled('year'), fn ($q) => $q->where('year', (int) $request->query('year')))
            ->when($request->filled('facility_id'), fn ($q) => $q->where('facility_id', (int) $request->query('facility_id')));

        $this->applySort($query, $request, ['id', 'year', 'pagu', 'committed', 'actual'], 'year');

        return $this->paginated($query->paginate($this->perPage($request)));
    }

    public function store(BudgetRequest $request): JsonResponse
    {
        $this->authorize('create', Budget::class);

        $data = $request->validated();
        $this->ensureFacilityWritable($request, (int) $data['facility_id']);

        $budget = Budget::query()->create($data);

        AuditLogger::write('MASTER', 'budget.created', $budget, null, $data);

        return $this->created($budget->toArray());
    }

    public function show(Budget $budget): JsonResponse
    {
        $this->authorize('view', $budget);

        return $this->ok($budget->load(['facility', 'fundSource'])->toArray());
    }

    public function update(BudgetRequest $request, Budget $budget): JsonResponse
    {
        $this->authorize('update', $budget);

        $data = $request->validated();
        $this->ensureFacilityWritable($request, (int) $data['facility_id']);

        $before = $budget->toArray();
        $budget->update($data);

        AuditLogger::write('MASTER', 'budget.updated', $budget, $before, $budget->toArray());

        return $this->ok($budget->fresh()->toArray());
    }

    public function destroy(Budget $budget): JsonResponse
    {
        $this->authorize('delete', $budget);

        if ((float) $budget->committed > 0 || (float) $budget->actual > 0) {
            return response()->json([
                'message' => 'Pagu sudah memiliki komitmen/realisasi, tidak bisa dihapus.',
            ], 422);
        }

        $before = $budget->toArray();
        $budget->delete();

        AuditLogger::write('MASTER', 'budget.deleted', $budget, $before, null);

        return $this->ok(['message' => 'Pagu dihapus.']);
    }

    private function ensureFacilityWritable(Request $request, int $facilityId): void
    {
        $access = new FacilityAccess($request->user());

        abort_unless($access->canWrite($facilityId), 403, 'Tidak berwenang pada fasilitas ini.');
    }
}
