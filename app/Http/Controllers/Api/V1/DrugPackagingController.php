<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\DrugPackagingRequest;
use App\Models\Drug;
use App\Models\DrugPackaging;
use App\Support\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Kemasan selalu berada di bawah obat: /drugs/{drug}/packagings.
 */
class DrugPackagingController extends ApiController
{
    public function index(Request $request, Drug $drug): JsonResponse
    {
        $this->authorize('viewAny', DrugPackaging::class);

        $query = DrugPackaging::query()
            ->where('drug_id', $drug->getKey())
            ->orderBy('level');

        return $this->paginated($query->paginate($this->perPage($request)));
    }

    public function store(DrugPackagingRequest $request, Drug $drug): JsonResponse
    {
        $this->authorize('create', DrugPackaging::class);

        $packaging = $drug->packagings()->create($request->validated());

        AuditLogger::write('MASTER', 'drug_packaging.created', $packaging, null, $request->validated());

        return $this->created($packaging->toArray());
    }

    public function show(Drug $drug, DrugPackaging $packaging): JsonResponse
    {
        $this->authorize('view', $packaging);
        abort_unless($packaging->drug_id === $drug->getKey(), 404);

        return $this->ok($packaging->toArray());
    }

    public function update(DrugPackagingRequest $request, Drug $drug, DrugPackaging $packaging): JsonResponse
    {
        $this->authorize('update', $packaging);
        abort_unless($packaging->drug_id === $drug->getKey(), 404);

        $before = $packaging->toArray();
        $packaging->update($request->validated());

        AuditLogger::write('MASTER', 'drug_packaging.updated', $packaging, $before, $packaging->toArray());

        return $this->ok($packaging->fresh()->toArray());
    }

    public function destroy(Drug $drug, DrugPackaging $packaging): JsonResponse
    {
        $this->authorize('delete', $packaging);
        abort_unless($packaging->drug_id === $drug->getKey(), 404);

        $before = $packaging->toArray();
        $packaging->delete();

        AuditLogger::write('MASTER', 'drug_packaging.deleted', $packaging, $before, null);

        return $this->ok(['message' => 'Kemasan dihapus.']);
    }
}
