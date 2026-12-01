<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\FacilityRequest;
use App\Models\Facility;
use App\Support\AuditLogger;
use App\Support\FacilityAccess;
use App\Support\MasterDataDeletion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FacilityController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Facility::class);

        $visibleIds = (new FacilityAccess($request->user()))->visibleFacilityIds();

        $query = Facility::query()
            ->with(['parent:id,name,code'])
            ->whereIn('id', $visibleIds)
            ->when($request->filled('q'), fn ($q) => $q->where(function ($inner) use ($request): void {
                $term = '%'.$request->string('q').'%';
                $inner->where('name', 'like', $term)->orWhere('code', 'like', $term);
            }))
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->string('type')))
            ->when($request->filled('is_active'), fn ($q) => $q->where('is_active', $request->boolean('is_active')));

        $this->applySort($query, $request, ['id', 'code', 'name', 'type', 'is_active'], 'code');

        return $this->paginated($query->paginate($this->perPage($request)));
    }

    public function store(FacilityRequest $request): JsonResponse
    {
        $this->authorize('create', Facility::class);

        $facility = Facility::query()->create($request->validated());

        AuditLogger::write('MASTER', 'facility.created', $facility, null, $request->validated());

        return $this->created($facility->toArray());
    }

    public function show(Facility $facility): JsonResponse
    {
        $this->authorize('view', $facility);

        return $this->ok($facility->toArray());
    }

    public function update(FacilityRequest $request, Facility $facility): JsonResponse
    {
        $this->authorize('update', $facility);

        $before = $facility->toArray();
        $facility->update($request->validated());

        AuditLogger::write('MASTER', 'facility.updated', $facility, $before, $facility->toArray());

        return $this->ok($facility->fresh()->toArray());
    }

    public function destroy(Facility $facility): JsonResponse
    {
        $this->authorize('delete', $facility);

        if (MasterDataDeletion::facilityIsUsed($facility)) {
            return response()->json([
                'message' => __('master.delete.facility_used'),
            ], 422);
        }

        $before = $facility->toArray();
        $facility->delete();

        AuditLogger::write('MASTER', 'facility.deleted', $facility, $before, null);

        return $this->ok(['message' => __('master.delete.facility_success')]);
    }
}
