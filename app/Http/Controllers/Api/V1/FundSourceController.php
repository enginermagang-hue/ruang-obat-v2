<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\FundSourceRequest;
use App\Models\FundSource;
use App\Support\AuditLogger;
use App\Support\MasterDataDeletion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FundSourceController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', FundSource::class);

        $query = FundSource::query()
            ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', '%'.$request->string('q').'%'))
            ->when($request->filled('tipe_penyaluran'), fn ($q) => $q->where('tipe_penyaluran', $request->string('tipe_penyaluran')))
            ->when($request->filled('owner_type'), fn ($q) => $q->where('owner_type', $request->string('owner_type')));

        $this->applySort($query, $request, ['id', 'code', 'name'], 'code');

        return $this->paginated($query->paginate($this->perPage($request)));
    }

    public function store(FundSourceRequest $request): JsonResponse
    {
        $this->authorize('create', FundSource::class);

        $source = FundSource::query()->create($request->validated());

        AuditLogger::write('MASTER', 'fund_source.created', $source, null, $request->validated());

        return $this->created($source->toArray());
    }

    public function show(FundSource $fundSource): JsonResponse
    {
        $this->authorize('view', $fundSource);

        return $this->ok($fundSource->toArray());
    }

    public function update(FundSourceRequest $request, FundSource $fundSource): JsonResponse
    {
        $this->authorize('update', $fundSource);

        $before = $fundSource->toArray();
        $fundSource->update($request->validated());

        AuditLogger::write('MASTER', 'fund_source.updated', $fundSource, $before, $fundSource->toArray());

        return $this->ok($fundSource->fresh()->toArray());
    }

    public function destroy(FundSource $fundSource): JsonResponse
    {
        $this->authorize('delete', $fundSource);

        if (MasterDataDeletion::fundSourceIsUsed($fundSource)) {
            return response()->json([
                'message' => __('master.delete.fund_source_used'),
            ], 422);
        }

        $before = $fundSource->toArray();
        $fundSource->delete();

        AuditLogger::write('MASTER', 'fund_source.deleted', $fundSource, $before, null);

        return $this->ok(['message' => __('master.delete.fund_source_success')]);
    }
}
