<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\DrugImportRequest;
use App\Models\Drug;
use App\Services\Import\DrugImportService;
use Illuminate\Http\JsonResponse;

/**
 * Impor obat: baris valid disimpan, baris gagal dilaporkan per baris.
 */
class DrugImportController extends ApiController
{
    public function store(DrugImportRequest $request, DrugImportService $service): JsonResponse
    {
        $this->authorize('create', Drug::class);
        $this->authorize('update', new Drug);

        return $this->ok($service->import($request->file('file')));
    }
}
