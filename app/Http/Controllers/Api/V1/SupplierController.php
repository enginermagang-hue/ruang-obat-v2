<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\SupplierRequest;
use App\Models\Supplier;
use App\Support\AuditLogger;
use App\Support\MasterDataDeletion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SupplierController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Supplier::class);

        $query = Supplier::query()
            ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', '%'.$request->string('q').'%'))
            ->when($request->filled('is_active'), fn ($q) => $q->where('is_active', $request->boolean('is_active')));

        $this->applySort($query, $request, ['id', 'name', 'is_active'], 'name');

        return $this->paginated($query->paginate($this->perPage($request)));
    }

    public function store(SupplierRequest $request): JsonResponse
    {
        $this->authorize('create', Supplier::class);

        $supplier = Supplier::query()->create($request->validated());

        AuditLogger::write('MASTER', 'supplier.created', $supplier, null, $request->validated());

        return $this->created($supplier->toArray());
    }

    public function show(Supplier $supplier): JsonResponse
    {
        $this->authorize('view', $supplier);

        return $this->ok($supplier->toArray());
    }

    public function update(SupplierRequest $request, Supplier $supplier): JsonResponse
    {
        $this->authorize('update', $supplier);

        $before = $supplier->toArray();
        $supplier->update($request->validated());

        AuditLogger::write('MASTER', 'supplier.updated', $supplier, $before, $supplier->toArray());

        return $this->ok($supplier->fresh()->toArray());
    }

    public function destroy(Supplier $supplier): JsonResponse
    {
        $this->authorize('delete', $supplier);

        if (MasterDataDeletion::supplierIsUsed($supplier)) {
            return response()->json([
                'message' => __('master.delete.supplier_used'),
            ], 422);
        }

        $before = $supplier->toArray();
        $supplier->delete();

        AuditLogger::write('MASTER', 'supplier.deleted', $supplier, $before, null);

        return $this->ok(['message' => __('master.delete.supplier_success')]);
    }
}
