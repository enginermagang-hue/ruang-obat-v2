<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\DrugPriceRequest;
use App\Models\DrugPrice;
use App\Support\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DrugPriceController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', DrugPrice::class);

        $query = DrugPrice::query()->with(['drug', 'fundSource'])
            ->when($request->filled('drug_id'), fn ($q) => $q->where('drug_id', (int) $request->query('drug_id')))
            ->when($request->filled('fund_source_id'), fn ($q) => $q->where('fund_source_id', (int) $request->query('fund_source_id')));

        $this->applySort($query, $request, ['id', 'valid_from', 'price'], 'valid_from');

        return $this->paginated($query->paginate($this->perPage($request)));
    }

    public function store(DrugPriceRequest $request): JsonResponse
    {
        $this->authorize('create', DrugPrice::class);

        $price = DrugPrice::query()->create($request->validated());

        AuditLogger::write('MASTER', 'drug_price.created', $price, null, $request->validated());

        return $this->created($price->toArray());
    }

    public function show(DrugPrice $drugPrice): JsonResponse
    {
        $this->authorize('view', $drugPrice);

        return $this->ok($drugPrice->load(['drug', 'fundSource'])->toArray());
    }

    public function update(DrugPriceRequest $request, DrugPrice $drugPrice): JsonResponse
    {
        $this->authorize('update', $drugPrice);

        $before = $drugPrice->toArray();
        $drugPrice->update($request->validated());

        AuditLogger::write('MASTER', 'drug_price.updated', $drugPrice, $before, $drugPrice->toArray());

        return $this->ok($drugPrice->fresh()->toArray());
    }

    public function destroy(DrugPrice $drugPrice): JsonResponse
    {
        $this->authorize('delete', $drugPrice);

        $before = $drugPrice->toArray();
        $drugPrice->delete();

        AuditLogger::write('MASTER', 'drug_price.deleted', $drugPrice, $before, null);

        return $this->ok(['message' => 'Harga obat dihapus.']);
    }
}
