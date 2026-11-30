<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\StockOpnameRequest;
use App\Models\StockOpname;
use App\Services\Inventory\OpnameService;
use App\Support\AuditLogger;
use App\Support\FacilityAccess;
use App\Support\FacilityQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StockOpnameController extends ApiController
{
    public function __construct(private readonly OpnameService $opnames) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', StockOpname::class);

        $query = FacilityQuery::apply(StockOpname::query()->with(['facility']), $request->user())
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('facility_id'), fn ($q) => $q->where('facility_id', (int) $request->query('facility_id')));

        $this->applySort($query, $request, ['id', 'period', 'status'], 'id');

        return $this->paginated($query->paginate($this->perPage($request)));
    }

    public function store(StockOpnameRequest $request): JsonResponse
    {
        $this->authorize('create', StockOpname::class);

        $data = $request->validated();

        abort_unless(
            (new FacilityAccess($request->user()))->canWrite((int) $data['facility_id']),
            403,
            'Tidak berwenang membuat opname fasilitas ini.'
        );

        $opname = $this->opnames->create($request->user(), $data);

        AuditLogger::write('OPNAME', 'opname.created', $opname, null, $opname->toArray());

        return $this->created($opname->load('lines')->toArray());
    }

    public function show(StockOpname $stockOpname): JsonResponse
    {
        $this->authorize('view', $stockOpname);

        return $this->ok($stockOpname->load(['lines.stockLot.drug', 'facility'])->toArray());
    }

    public function submit(StockOpname $stockOpname): JsonResponse
    {
        $this->authorize('update', $stockOpname);

        $opname = $this->opnames->submit($stockOpname);

        AuditLogger::write('OPNAME', 'opname.submitted', $opname, null, ['status' => $opname->status]);

        return $this->ok($opname->load('lines')->toArray());
    }

    public function approve(StockOpname $stockOpname): JsonResponse
    {
        $this->authorize('approve', $stockOpname);

        $opname = $this->opnames->approve($stockOpname, request()->user());

        AuditLogger::write('OPNAME', 'opname.approved', $opname, null, ['status' => $opname->status]);

        return $this->ok($opname->load('lines')->toArray());
    }

    public function reject(StockOpname $stockOpname): JsonResponse
    {
        $this->authorize('approve', $stockOpname);

        $opname = $this->opnames->reject($stockOpname, request()->user());

        AuditLogger::write('OPNAME', 'opname.rejected', $opname, null, ['status' => $opname->status]);

        return $this->ok($opname->load('lines')->toArray());
    }
}
