<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\UserRequest;
use App\Models\User;
use App\Support\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Manajemen pengguna (Admin Dinas): daftar, buat, ubah, nonaktifkan/hapus.
 * Perubahan peran dicatat pada audit `MASTER/user.*`.
 */
class UserController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', User::class);

        $query = User::query()
            ->with(['facility:id,code,name', 'roles:id,name'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('facility_id'), fn ($q) => $q->where('facility_id', $request->integer('facility_id')))
            ->when($request->filled('q'), function ($q) use ($request): void {
                $term = '%'.$request->string('q')->trim().'%';
                $q->where(function ($inner) use ($term): void {
                    $inner->where('name', 'like', $term)->orWhere('email', 'like', $term);
                });
            });

        $this->applySort($query, $request, ['id', 'name', 'email', 'status', 'last_login_at'], 'name');

        $paginator = $query->paginate($this->perPage($request))->through(
            fn (User $user): array => $this->serialize($user),
        );

        return $this->paginated($paginator);
    }

    public function store(UserRequest $request): JsonResponse
    {
        $this->authorize('create', User::class);

        $data = $request->validated();

        $user = User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'facility_id' => $data['facility_id'] ?? null,
            'status' => $data['status'],
            'risk_role' => $data['risk_role'],
            'is_whitelisted' => (bool) ($data['is_whitelisted'] ?? false),
        ]);

        $user->syncRoles($data['roles']);

        AuditLogger::write('MASTER', 'user.created', $user, null, $this->serialize($user->refresh()));

        return $this->created($this->serialize($user->refresh()->load('facility', 'roles')));
    }

    public function update(UserRequest $request, User $user): JsonResponse
    {
        $this->authorize('update', $user);

        $data = $request->validated();
        $before = $this->serialize($user->load('facility', 'roles'));

        $payload = [
            'name' => $data['name'],
            'email' => $data['email'],
            'facility_id' => $data['facility_id'] ?? null,
            'status' => $data['status'],
            'risk_role' => $data['risk_role'],
            'is_whitelisted' => (bool) ($data['is_whitelisted'] ?? false),
        ];

        if (! empty($data['password'])) {
            $payload['password'] = $data['password'];
        }

        $user->forceFill($payload)->save();
        $user->syncRoles($data['roles']);

        $after = $this->serialize($user->refresh()->load('facility', 'roles'));

        AuditLogger::write('MASTER', 'user.updated', $user, $before, $after);

        return $this->ok($after);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        $this->authorize('delete', $user);

        if ((int) $user->getKey() === (int) $request->user()->getKey()) {
            return response()->json(['message' => 'Akun sendiri tidak dapat dihapus.'], 422);
        }

        $before = $this->serialize($user->load('facility', 'roles'));
        $user->delete();

        AuditLogger::write('MASTER', 'user.deleted', $user, $before, null);

        return $this->ok(['message' => 'Pengguna dihapus.']);
    }

    /**
     * @return array<string, mixed>
     */
    private function serialize(User $user): array
    {
        return [
            'id' => (int) $user->getKey(),
            'name' => $user->name,
            'email' => $user->email,
            'password' => '',
            'facility_id' => $user->facility_id === null ? null : (int) $user->facility_id,
            'facility' => $user->facility === null ? null : [
                'id' => (int) $user->facility->getKey(),
                'code' => $user->facility->code,
                'name' => $user->facility->name,
            ],
            'status' => $user->status,
            'risk_role' => $user->risk_role,
            'is_whitelisted' => (bool) $user->is_whitelisted,
            'roles' => $user->roles->pluck('name')->values()->all(),
            'roles_label' => $user->roles->pluck('name')->implode(', '),
            'last_login_at' => $user->last_login_at,
            'last_login_ip' => $user->last_login_ip,
        ];
    }
}
