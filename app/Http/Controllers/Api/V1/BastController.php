<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\FacilityScope;
use App\Http\Requests\BastRequest;
use App\Models\Bast;
use App\Models\Distribution;
use App\Models\User;
use App\Notifications\NotificationDispatcher;
use App\Services\Distribution\BastReceiver;
use App\Services\Storage\AttachmentStore;
use App\Support\AuditLogger;
use App\Support\FacilityAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BastController extends ApiController
{
    public function __construct(private readonly BastReceiver $receiver) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Bast::class);

        $query = Bast::query()
            ->with(['distribution.fromFacility', 'distribution.toFacility'])
            ->when($request->filled('q'), fn ($q) => $q->where('bast_number', 'like', '%'.$request->string('q').'%'));

        /** @var User $user */
        $user = $request->user();
        $access = new FacilityAccess($user);

        if ($access->scope() !== FacilityScope::ALL) {
            $visible = $access->visibleFacilityIds();
            // Pengirim memantau BAST yang diterima anak, penerima melihat miliknya.
            $query->whereHas('distribution', fn ($inner) => $inner
                ->whereIn('to_facility_id', $visible)
                ->orWhereIn('from_facility_id', $visible));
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

        $uploadedPath = null;

        if ($request->hasFile('signed_file')) {
            $uploadedPath = AttachmentStore::put($request->file('signed_file'), 'attachments/bast');
            $data['signed_file_path'] = $uploadedPath;
        }

        try {
            $bast = $this->receiver->receive($request->user(), $data);
        } catch (\Throwable $exception) {
            // Jangan tinggalkan berkas yatim bila BAST gagal dibuat (mis. sudah ada).
            AttachmentStore::delete($uploadedPath);

            throw $exception;
        }

        AuditLogger::write('BAST', 'bast.received', $bast, null, $bast->toArray(), $bast->bast_number);

        $distribution = $bast->distribution;

        if ($distribution !== null) {
            app(NotificationDispatcher::class)->notifyFacilityAudience(
                [(int) $distribution->from_facility_id],
                'bast.read',
                'approval',
                'notifications.approval.bast_received',
                'notifications.approval.bast_received_body',
                ['ref' => $bast->bast_number],
                route('distribution.bast.show', $bast),
                'success',
                $bast,
            );
        }

        return $this->created($bast->load(['discrepancies', 'distribution.items'])->toArray());
    }

    /**
     * Unduh dokumen BAST bertanda tangan dari disk privat.
     */
    public function signedFile(Bast $bast): StreamedResponse|JsonResponse
    {
        $this->authorize('view', $bast);

        $extension = pathinfo((string) $bast->signed_file_path, PATHINFO_EXTENSION);
        $filename = str_replace(['/', '\\'], '-', 'BAST-'.$bast->bast_number).($extension !== '' ? '.'.$extension : '');

        $response = AttachmentStore::download($bast->signed_file_path, $filename);

        if ($response === null) {
            return response()->json(['message' => __('distribution.storage.missing')], 404);
        }

        return $response;
    }

    public function show(Bast $bast): JsonResponse
    {
        $this->authorize('view', $bast);

        return $this->ok($bast->load(['discrepancies', 'distribution.items.drug', 'distribution.fromFacility', 'distribution.toFacility'])->toArray());
    }
}
