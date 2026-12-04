<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\SupplierImportRequest;
use App\Models\Supplier;
use App\Services\Import\SupplierImportService;
use Illuminate\Http\JsonResponse;

/**
 * Impor supplier: baris valid disimpan, baris gagal dilaporkan per baris.
 */
class SupplierImportController extends ApiController
{
    public function store(SupplierImportRequest $request, SupplierImportService $service): JsonResponse
    {
        $this->authorize('create', Supplier::class);
        $this->authorize('update', new Supplier);

        return $this->ok($service->import($request->file('file')));
    }
}
