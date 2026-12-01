<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\AuditLog;
use App\Support\FacilityQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Audit trail read-only. Daftar memakai isolasi fasilitas; log auth tanpa
 * fasilitas hanya terlihat oleh scope ALL.
 */
class AuditLogController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', AuditLog::class);

        $query = FacilityQuery::apply(
            AuditLog::query()
                ->with(['user:id,name', 'facility:id,code,name'])
                ->select([
                    'id', 'user_id', 'facility_id', 'event_group', 'event',
                    'subject_type', 'subject_id', 'doc_ref', 'ip_address', 'created_at',
                ]),
            $request->user(),
        )
            ->when($request->filled('event_group'), fn ($q) => $q->where('event_group', $request->string('event_group')))
            ->when($request->filled('event'), fn ($q) => $q->where('event', 'like', '%'.$request->string('event').'%'))
            ->when($request->filled('user_id'), fn ($q) => $q->where('user_id', $request->integer('user_id')))
            ->when($request->filled('q'), function ($q) use ($request): void {
                $term = '%'.$request->string('q')->trim().'%';
                $q->where(function ($inner) use ($term): void {
                    $inner->where('event', 'like', $term)
                        ->orWhere('doc_ref', 'like', $term)
                        ->orWhereHas('user', fn ($user) => $user->where('name', 'like', $term));
                });
            })
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', (string) $request->query('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', (string) $request->query('to')));

        $this->applySort($query, $request, ['id', 'created_at', 'event'], 'created_at');
        $query->orderByDesc('id');

        return $this->paginated($query->paginate($this->perPage($request)));
    }

    public function show(AuditLog $auditLog): JsonResponse
    {
        $this->authorize('view', $auditLog);

        return $this->ok($auditLog->load(['user:id,name', 'facility:id,code,name'])->toArray());
    }
}
