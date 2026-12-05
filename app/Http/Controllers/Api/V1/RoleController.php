<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\RolePermissionSyncRequest;
use App\Http\Requests\RoleRequest;
use App\Models\User;
use App\Support\AuditLogger;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Manajemen role & permission (Admin Dinas): role bawaan tidak dapat diganti
 * nama/dihapus, permission-nya tetap dapat disesuaikan kecuali `admin_dinas`;
 * permission `role.*` hanya untuk `admin_dinas`. Audit `MASTER/role.*`.
 */
class RoleController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('role.read'), 403);

        $query = Role::query()
            ->where('guard_name', 'web')
            ->when($request->filled('q'), function ($q) use ($request): void {
                $q->where('name', 'like', '%'.$request->string('q')->trim().'%');
            });

        $this->applySort($query, $request, ['id', 'name'], 'name');

        $paginator = $query->paginate($this->perPage($request))->through(
            fn (Role $role): array => $this->serialize($role, $this->usersCount($role)),
        );

        return $this->paginated($paginator);
    }

    public function show(Request $request, Role $role): JsonResponse
    {
        abort_unless($request->user()->can('role.read'), 403);

        return $this->ok($this->serialize($role, $this->usersCount($role)));
    }

    public function store(RoleRequest $request): JsonResponse
    {
        abort_unless($request->user()->can('role.create'), 403);

        $validated = $request->validated();
        $permissions = $validated['permissions'] ?? [];

        if ($permissions !== []) {
            abort_unless($request->user()->can('role.update'), 403);
        }

        if ($this->hasRolePermission($permissions)) {
            return response()->json(['message' => 'Izin role hanya dapat diberikan kepada Admin Dinas.'], 422);
        }

        $role = DB::transaction(function () use ($validated, $permissions): Role {
            $role = Role::query()->create([
                'name' => $validated['name'],
                'guard_name' => 'web',
            ]);

            if ($permissions !== []) {
                $role->syncPermissions($permissions);
            }

            app(PermissionRegistrar::class)->forgetCachedPermissions();

            return $role->refresh();
        });

        $after = $this->serialize($role, $this->usersCount($role));

        AuditLogger::write('MASTER', 'role.created', $role, null, $after);

        return $this->created($after);
    }

    public function update(RoleRequest $request, Role $role): JsonResponse
    {
        abort_unless($request->user()->can('role.update'), 403);

        if ($role->name === 'admin_dinas') {
            return response()->json(['message' => 'Role bawaan tidak dapat diubah.'], 422);
        }

        $validated = $request->validated();
        $nameChanged = $role->name !== $validated['name'];
        $permissions = array_key_exists('permissions', $validated) ? $validated['permissions'] : null;

        if ($this->isSystem($role) && $nameChanged) {
            return response()->json(['message' => 'Role bawaan tidak dapat diubah.'], 422);
        }

        if ($permissions !== null && $this->hasRolePermission($permissions)) {
            return response()->json(['message' => 'Izin role hanya dapat diberikan kepada Admin Dinas.'], 422);
        }

        $before = $this->serialize($role, $this->usersCount($role));

        DB::transaction(function () use ($role, $validated, $nameChanged, $permissions): void {
            if ($nameChanged) {
                $role->forceFill(['name' => $validated['name']])->save();
            }

            if ($permissions !== null) {
                $role->syncPermissions($permissions);
            }

            app(PermissionRegistrar::class)->forgetCachedPermissions();
        });

        $after = $this->serialize($role->refresh(), $this->usersCount($role));

        if ($nameChanged) {
            AuditLogger::write('MASTER', 'role.updated', $role, $before, $after);
        }

        if ($permissions !== null && $before['permissions'] !== $after['permissions']) {
            AuditLogger::write('MASTER', 'role.permissions_synced', $role, $before, $after);
        }

        return $this->ok($after);
    }

    public function destroy(Request $request, Role $role): JsonResponse
    {
        abort_unless($request->user()->can('role.delete'), 403);

        if ($this->isSystem($role)) {
            return response()->json(['message' => 'Role bawaan tidak dapat dihapus.'], 422);
        }

        if ($this->usersCount($role) > 0) {
            return response()->json(['message' => 'Role masih terpasang pada pengguna dan tidak dapat dihapus.'], 422);
        }

        $before = $this->serialize($role, $this->usersCount($role));

        $role->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        AuditLogger::write('MASTER', 'role.deleted', $role, $before, null);

        return $this->ok(['message' => 'Role dihapus.']);
    }

    public function syncPermissions(RolePermissionSyncRequest $request, Role $role): JsonResponse
    {
        abort_unless($request->user()->can('role.update'), 403);

        if ($role->name === 'admin_dinas') {
            return response()->json(['message' => 'Permission Admin Dinas tidak dapat diubah.'], 422);
        }

        $permissions = $request->validated('permissions');

        if ($this->hasRolePermission($permissions)) {
            return response()->json(['message' => 'Izin role hanya dapat diberikan kepada Admin Dinas.'], 422);
        }

        $before = $this->serialize($role, $this->usersCount($role));

        DB::transaction(function () use ($role, $permissions): void {
            $role->syncPermissions($permissions);
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        });

        $after = $this->serialize($role->refresh(), $this->usersCount($role));

        AuditLogger::write('MASTER', 'role.permissions_synced', $role, $before, $after);

        return $this->ok($after);
    }

    private function isSystem(Role $role): bool
    {
        return array_key_exists($role->name, RolePermissionSeeder::ROLES);
    }

    /**
     * @param  array<int, string>  $permissions
     */
    private function hasRolePermission(array $permissions): bool
    {
        return collect($permissions)->contains(
            fn (string $name): bool => str_starts_with($name, 'role.'),
        );
    }

    private function usersCount(Role $role): int
    {
        return DB::table('model_has_roles')
            ->where('role_id', $role->getKey())
            ->where('model_type', User::class)
            ->count();
    }

    /**
     * @return array<string, mixed>
     */
    private function serialize(Role $role, int $usersCount = 0): array
    {
        return [
            'id' => (int) $role->getKey(),
            'name' => $role->name,
            'guard_name' => $role->guard_name,
            'is_system' => $this->isSystem($role),
            'permissions' => $role->permissions->pluck('name')->sort()->values()->all(),
            'permissions_count' => $role->permissions->count(),
            'users_count' => $usersCount,
        ];
    }
}
