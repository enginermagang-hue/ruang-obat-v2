<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\FacilityScope;
use App\Http\Requests\BastRequest;
use App\Models\Bast;
use App\Models\Distribution;
use App\Models\User;
use App\Services\Distribution\BastReceiver;
use App\Support\AuditLogger;
use App\Support\FacilityAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BastController extends ApiController
{
    public function __construct(private readonly BastReceiver $receiver) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Bast::class);

        $query = Bast::query()
            ->with(['distribution'])
            ->when($request->filled('q'), fn ($q) => $q->where('bast_number', 'like', '%'.$request->string('q').'%'));

        /** @var User $user */
        $user = $request->user();
        $access = new FacilityAccess($user);

        if ($access->scope() !== FacilityScope::ALL) {
            $visible = $access->visibleFacilityIds();
            $query->whereHas('distribution', fn ($inner) => $inner->whereIn('to_facility_id', $visible));
        }

        $this->applySort($query, $request, ['id', 'bast_number', 'received_at'], 'id');

        return $this->paginated($query->paginate($this->perPage($request)));
    }

    public function store(BastRequest $request): JsonResponse
    {
        $this->authorize('create', Bast::class);

        $data = $request->validated();
        $distribution = Distribution::query()->findOrFail($data['distribution_id']);

        if (! (new FacilityAccess($request->user()))->canWrite((int) $distribution->to_facility_id)) {
            return response()->json([
                'message' => 'BAST hanya bisa dibuat oleh fasilitas penerima.',
            ], 403);
        }

        $bast = $this->receiver->receive($request->user(), $data);

        AuditLogger::write('BAST', 'bast.received', $bast, null, $bast->toArray(), $bast->bast_number);

        return $this->created($bast->load(['discrepancies', 'distribution.items'])->toArray());
    }

    public function show(Bast $bast): JsonResponse
    {
        $this->authorize('view', $bast);

        return $this->ok($bast->load(['discrepancies', 'distribution.items.drug', 'distribution.fromFacility', 'distribution.toFacility'])->toArray());
    }
}
