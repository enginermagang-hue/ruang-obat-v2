<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\DrugRequest;
use App\Models\Drug;
use App\Support\AuditLogger;
use App\Support\MasterDataDeletion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DrugController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Drug::class);

        $query = Drug::query()
            ->when($request->filled('q'), function ($q) use ($request): void {
                $term = '%'.$request->string('q').'%';
                $q->where(function ($inner) use ($term): void {
                    $inner->where('generic_name', 'like', $term)
                        ->orWhere('brand_name', 'like', $term)
                        ->orWhere('kfa_poak_code', 'like', $term);
                });
            })
            ->when($request->filled('category'), fn ($q) => $q->where('category', (string) $request->string('category')))
            ->when($request->filled('is_active'), fn ($q) => $q->where('is_active', $request->boolean('is_active')));

        $this->applySort($query, $request, ['id', 'generic_name', 'category', 'is_active'], 'generic_name');

        return $this->paginated($query->paginate($this->perPage($request)));
    }

    public function categories(): JsonResponse
    {
        $this->authorize('viewAny', Drug::class);

        return $this->ok(Drug::query()->categories()->pluck('category')->all());
    }

    public function store(DrugRequest $request): JsonResponse
    {
        $this->authorize('create', Drug::class);

        $drug = Drug::query()->create($request->validated());

        AuditLogger::write('MASTER', 'drug.created', $drug, null, $request->validated());

        return $this->created($drug->toArray());
    }

    public function show(Drug $drug): JsonResponse
    {
        $this->authorize('view', $drug);

        return $this->ok($drug->load('packagings')->toArray());
    }

    public function update(DrugRequest $request, Drug $drug): JsonResponse
    {
        $this->authorize('update', $drug);

        $before = $drug->toArray();
        $drug->update($request->validated());

        AuditLogger::write('MASTER', 'drug.updated', $drug, $before, $drug->toArray());

        return $this->ok($drug->fresh()->toArray());
    }

    public function destroy(Drug $drug): JsonResponse
    {
        $this->authorize('delete', $drug);

        if (MasterDataDeletion::drugIsUsed($drug)) {
            return response()->json([
                'message' => __('master.delete.drug_used'),
            ], 422);
        }

        $before = $drug->toArray();
        $drug->delete();

        AuditLogger::write('MASTER', 'drug.deleted', $drug, $before, null);

        return $this->ok(['message' => __('master.delete.drug_success')]);
    }
}
