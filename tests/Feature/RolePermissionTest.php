<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

function roleAdmin(string $email): User
{
    return User::query()->where('email', $email)->firstOrFail();
}

it('lets only the admin list roles and permissions', function () {
    Sanctum::actingAs(roleAdmin('admin@ruang-obat.test'));

    $this->getJson('/api/v1/roles')
        ->assertOk()
        ->assertJsonStructure(['data', 'meta'])
        ->assertJsonPath('data.0.name', 'admin_dinas');

    $this->getJson('/api/v1/permissions')
        ->assertOk()
        ->assertJsonStructure(['data' => ['groups']]);

    Sanctum::actingAs(roleAdmin('kepala.gudang@ruang-obat.test'));

    $this->getJson('/api/v1/roles')->assertForbidden();
    $this->getJson('/api/v1/permissions')->assertForbidden();

    Sanctum::actingAs(roleAdmin('operator.pkm@ruang-obat.test'));

    $this->getJson('/api/v1/roles')->assertForbidden();
});

it('creates a custom role, syncs its permissions, and writes audits', function () {
    Sanctum::actingAs(roleAdmin('admin@ruang-obat.test'));

    $this->postJson('/api/v1/roles', ['name' => 'petugas_laporan'])
        ->assertCreated()
        ->assertJsonPath('data.name', 'petugas_laporan')
        ->assertJsonPath('data.is_system', false);

    $role = Role::query()->where('name', 'petugas_laporan')->firstOrFail();

    $this->putJson("/api/v1/roles/{$role->id}/permissions", [
        'permissions' => ['drug.read', 'report.read', 'report.export'],
    ])->assertOk()
        ->assertJsonPath('data.permissions', ['drug.read', 'report.export', 'report.read']);

    expect($role->fresh()->hasPermissionTo('report.export'))->toBeTrue();

    $this->assertDatabaseHas('audit_logs', ['event' => 'role.created']);
    $this->assertDatabaseHas('audit_logs', ['event' => 'role.permissions_synced']);
});

it('creates and updates a role with permissions in one request', function () {
    Sanctum::actingAs(roleAdmin('admin@ruang-obat.test'));

    $this->postJson('/api/v1/roles', [
        'name' => 'petugas_gabungan',
        'permissions' => ['drug.read', 'report.read', 'report.export'],
    ])->assertCreated()
        ->assertJsonPath('data.name', 'petugas_gabungan')
        ->assertJsonPath('data.permissions', ['drug.read', 'report.export', 'report.read']);

    $role = Role::query()->where('name', 'petugas_gabungan')->firstOrFail();

    expect($role->hasPermissionTo('report.export'))->toBeTrue();
    $this->assertDatabaseHas('audit_logs', ['event' => 'role.created']);

    $this->putJson("/api/v1/roles/{$role->id}", [
        'name' => 'petugas_gabungan_baru',
        'permissions' => ['drug.read', 'stock.read'],
    ])->assertOk()
        ->assertJsonPath('data.name', 'petugas_gabungan_baru')
        ->assertJsonPath('data.permissions', ['drug.read', 'stock.read']);

    expect($role->fresh()->hasPermissionTo('report.export'))->toBeFalse();
    $this->assertDatabaseHas('audit_logs', ['event' => 'role.updated']);
    $this->assertDatabaseHas('audit_logs', ['event' => 'role.permissions_synced']);
});

it('lets system roles change permissions without renaming', function () {
    Sanctum::actingAs(roleAdmin('admin@ruang-obat.test'));

    $system = Role::query()->where('name', 'apoteker_pj')->firstOrFail();

    $this->putJson("/api/v1/roles/{$system->id}", [
        'name' => 'apoteker_pj',
        'permissions' => ['drug.read'],
    ])->assertOk()
        ->assertJsonPath('data.name', 'apoteker_pj')
        ->assertJsonPath('data.permissions', ['drug.read']);

    expect($system->fresh()->hasPermissionTo('drug.read'))->toBeTrue();
});

it('requires update permission to assign permissions while creating a role', function () {
    $user = roleAdmin('operator.pkm@ruang-obat.test');
    $user->givePermissionTo('role.create');

    Sanctum::actingAs($user);

    $this->postJson('/api/v1/roles', [
        'name' => 'role_tanpa_update',
        'permissions' => ['drug.read'],
    ])->assertForbidden();

    expect(Role::query()->where('name', 'role_tanpa_update')->exists())->toBeFalse();

    $this->postJson('/api/v1/roles', ['name' => 'role_tanpa_update'])
        ->assertCreated()
        ->assertJsonPath('data.permissions', []);
});

it('rejects role permissions in combined role requests', function () {
    Sanctum::actingAs(roleAdmin('admin@ruang-obat.test'));

    $this->postJson('/api/v1/roles', [
        'name' => 'custom_role_permission',
        'permissions' => ['drug.read', 'role.read'],
    ])->assertUnprocessable();

    expect(Role::query()->where('name', 'custom_role_permission')->exists())->toBeFalse();

    $role = Role::query()->create(['name' => 'custom_role_guard', 'guard_name' => 'web']);

    $this->putJson("/api/v1/roles/{$role->id}", [
        'name' => 'custom_role_guard',
        'permissions' => ['role.read'],
    ])->assertUnprocessable();

    expect($role->fresh()->hasPermissionTo('role.read'))->toBeFalse();
});

it('rejects invalid role names and duplicate names', function () {
    Sanctum::actingAs(roleAdmin('admin@ruang-obat.test'));

    $this->postJson('/api/v1/roles', ['name' => 'Nama Spasi!'])->assertUnprocessable();
    $this->postJson('/api/v1/roles', ['name' => 'apoteker_pj'])->assertUnprocessable();
});

it('protects system roles from update, delete, and permission changes', function () {
    Sanctum::actingAs(roleAdmin('admin@ruang-obat.test'));

    $system = Role::query()->where('name', 'apoteker_pj')->firstOrFail();

    $this->putJson("/api/v1/roles/{$system->id}", ['name' => 'apoteker_ubahan'])->assertStatus(422);
    $this->deleteJson("/api/v1/roles/{$system->id}")->assertStatus(422);

    $admin = Role::query()->where('name', 'admin_dinas')->firstOrFail();

    $this->putJson("/api/v1/roles/{$admin->id}", [
        'name' => 'admin_dinas',
        'permissions' => ['drug.read'],
    ])->assertStatus(422);

    $this->putJson("/api/v1/roles/{$admin->id}/permissions", ['permissions' => ['drug.read']])->assertStatus(422);
    $this->deleteJson("/api/v1/roles/{$admin->id}")->assertStatus(422);
});

it('rejects assigning role permissions to a non admin role', function () {
    Sanctum::actingAs(roleAdmin('admin@ruang-obat.test'));

    $role = Role::query()->create(['name' => 'custom_role', 'guard_name' => 'web']);

    $this->putJson("/api/v1/roles/{$role->id}/permissions", [
        'permissions' => ['drug.read', 'role.read'],
    ])->assertStatus(422);

    expect($role->fresh()->hasPermissionTo('role.read'))->toBeFalse();
});

it('rejects deleting a role that is still assigned to users', function () {
    Sanctum::actingAs(roleAdmin('admin@ruang-obat.test'));

    $role = Role::query()->create(['name' => 'custom_terpakai', 'guard_name' => 'web']);

    $user = User::query()->where('email', 'operator.pkm@ruang-obat.test')->firstOrFail();
    $user->assignRole($role);

    $this->deleteJson("/api/v1/roles/{$role->id}")->assertStatus(422);

    expect(Role::query()->whereKey($role->id)->exists())->toBeTrue();
});

it('deletes an unused custom role and writes an audit entry', function () {
    Sanctum::actingAs(roleAdmin('admin@ruang-obat.test'));

    $role = Role::query()->create(['name' => 'custom_hapus', 'guard_name' => 'web']);

    $this->deleteJson("/api/v1/roles/{$role->id}")
        ->assertOk()
        ->assertJsonPath('data.message', 'Role dihapus.');

    expect(Role::query()->whereKey($role->id)->exists())->toBeFalse();
    $this->assertDatabaseHas('audit_logs', ['event' => 'role.deleted']);
});

it('renders the roles page for the admin only', function () {
    $this->actingAs(roleAdmin('admin@ruang-obat.test'))
        ->get('/peran')
        ->assertOk()
        ->assertSee('Peran & izin')
        ->assertSee('Matriks permission')
        ->assertSee('Klik baris role untuk melihat dan mengubah nama serta permission-nya.')
        ->assertSee('role-modal', false)
        ->assertSee('roleEditor', false)
        ->assertSee('Simpan role')
        ->assertSee('Deskripsi');

    $this->actingAs(roleAdmin('kepala.gudang@ruang-obat.test'))
        ->get('/peran')
        ->assertForbidden();

    $this->actingAs(roleAdmin('operator.pustu@ruang-obat.test'))
        ->get('/peran')
        ->assertForbidden();
});

it('exposes a label and description for every permission', function () {
    Sanctum::actingAs(roleAdmin('admin@ruang-obat.test'));

    $groups = collect($this->getJson('/api/v1/permissions')->assertOk()->json('data.groups'));
    $permissions = $groups->flatMap(fn (array $group): array => $group['permissions']);

    expect($groups)->not->toBeEmpty()
        ->and($groups->every(fn (array $group): bool => $group['label'] !== '' && $group['permissions'] !== []))->toBeTrue()
        ->and($permissions)->toHaveCount(Permission::query()->where('guard_name', 'web')->count())
        ->and($permissions->every(fn (array $permission): bool => $permission['label'] !== '' && $permission['description'] !== ''))->toBeTrue()
        ->and($permissions->firstWhere('name', 'role.read')['description'])->toBe('Melihat peran & izin.');
});
