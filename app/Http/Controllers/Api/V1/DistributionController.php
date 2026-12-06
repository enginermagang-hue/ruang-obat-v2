<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\FacilityScope;
use App\Http\Requests\DistributionRequest;
use App\Models\Distribution;
use App\Models\FundSource;
use App\Models\StockRequest;
use App\Models\User;
use App\Notifications\NotificationDispatcher;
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
            ->with(['fromFacility', 'toFacility', 'fundSource', 'inTransit'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('from_facility_id'), fn ($q) => $q->where('from_facility_id', $request->integer('from_facility_id')))
            ->when($request->filled('to_facility_id'), fn ($q) => $q->where('to_facility_id', $request->integer('to_facility_id')))
            ->when($request->filled('fund_source_id'), fn ($q) => $q->where('fund_source_id', $request->integer('fund_source_id')))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('issued_at', '>=', (string) $request->query('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('issued_at', '<=', (string) $request->query('to')))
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

        $paginator = $query
            ->paginate($this->perPage($request))
            ->through(fn (Distribution $distribution): array => array_merge($distribution->toArray(), [
                'in_transit_days' => $distribution->inTransit?->days_in_transit,
            ]));

        return $this->paginated($paginator);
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

        if (! empty($data['request_id'])) {
            $stockRequest = StockRequest::query()->findOrFail($data['request_id']);

            $matchesRequest = $stockRequest->status === 'approved'
                && (int) $stockRequest->parent_facility_id === (int) $data['from_facility_id']
                && (int) $stockRequest->facility_id === (int) $data['to_facility_id']
                && (int) $stockRequest->fund_source_id === (int) $data['fund_source_id'];

            if (! $matchesRequest) {
                throw ValidationException::withMessages([
                    'request_id' => __('distribution.errors.request_mismatch'),
                ]);
            }
        }

        $distribution = $this->issuer->issue($request->user(), $data);

        AuditLogger::write('DISTRIBUTION', 'distribution.issued', $distribution, null, $distribution->toArray(), $distribution->sbbk_number);

        app(NotificationDispatcher::class)->notifyFacilityAudience(
            [(int) $distribution->to_facility_id],
            'distribution.read',
            'in_transit',
            'notifications.approval.sbbk_in_transit',
            'notifications.approval.sbbk_in_transit_body',
            ['ref' => $distribution->sbbk_number],
            route('distribution.sbbk.show', $distribution),
            'info',
            $distribution,
        );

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
