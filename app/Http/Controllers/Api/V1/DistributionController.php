<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\FacilityScope;
use App\Http\Requests\DistributionRequest;
use App\Models\Distribution;
use App\Models\FundSource;
use App\Models\User;
use App\Services\Distribution\DistributionIssuer;
use App\Support\AuditLogger;
use App\Support\FacilityAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class DistributionController extends ApiController
{
    public function __construct(private readonly DistributionIssuer $issuer) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Distribution::class);

        $query = Distribution::query()
            ->with(['fromFacility', 'toFacility', 'fundSource'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('q'), fn ($q) => $q->where('sbbk_number', 'like', '%'.$request->string('q').'%'));

        /** @var User $user */
        $user = $request->user();
        $access = new FacilityAccess($user);
        $visible = $access->visibleFacilityIds();

        if ($access->scope() !== FacilityScope::ALL) {
            $query->where(function ($inner) use ($visible): void {
                $inner->whereIn('from_facility_id', $visible)->orWhereIn('to_facility_id', $visible);
            });
        }

        $this->applySort($query, $request, ['id', 'sbbk_number', 'status', 'issued_at'], 'id');

        return $this->paginated($query->paginate($this->perPage($request)));
    }

    public function store(DistributionRequest $request): JsonResponse
    {
        $this->authorize('create', Distribution::class);

        $data = $request->validated();

        $fundSource = FundSource::query()->findOrFail($data['fund_source_id']);

        if ($fundSource->tipe_penyaluran !== 'VIA_IFK') {
            return response()->json([
                'message' => 'Distribusi hanya untuk sumber dana VIA_IFK.',
            ], 422);
        }

        if (! (new FacilityAccess($request->user()))->canWrite((int) $data['from_facility_id'], allowChildWrite: true)) {
            return response()->json(['message' => 'Tidak berwenang menerbitkan SBBK dari fasilitas ini.'], 403);
        }

        foreach ((array) $data['items'] as $item) {
            if (is_array($item) && (int) $item['fund_source_id'] !== (int) $data['fund_source_id']) {
                throw ValidationException::withMessages([
                    'items' => 'Sumber dana item harus sama dengan sumber dana distribusi.',
                ]);
            }
        }

        $distribution = $this->issuer->issue($request->user(), $data);

        AuditLogger::write('DISTRIBUTION', 'distribution.issued', $distribution, null, $distribution->toArray(), $distribution->sbbk_number);

        return $this->created($distribution->load(['items', 'inTransit'])->toArray());
    }

    public function show(Distribution $distribution): JsonResponse
    {
        $this->authorize('view', $distribution);

        return $this->ok($distribution->load([
            'items.drug', 'fromFacility', 'toFacility', 'fundSource', 'bast.discrepancies', 'inTransit',
        ])->toArray());
    }
}
