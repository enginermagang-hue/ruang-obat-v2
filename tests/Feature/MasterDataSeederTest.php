<?php

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('seeds master data idempotently', function () {
    $this->seed(DatabaseSeeder::class);

    $snapshot = fn (): array => [
        'facilities' => DB::table('facilities')->count(),
        'fund_sources' => DB::table('fund_sources')->count(),
        'budgets' => DB::table('budgets')->count(),
        'suppliers' => DB::table('suppliers')->count(),
        'drugs' => DB::table('drugs')->count(),
        'drug_packagings' => DB::table('drug_packagings')->count(),
        'users' => DB::table('users')->count(),
        'roles' => DB::table('roles')->count(),
        'permissions' => DB::table('permissions')->count(),
        'role_has_permissions' => DB::table('role_has_permissions')->count(),
        'model_has_roles' => DB::table('model_has_roles')->count(),
        'document_sequences' => DB::table('document_sequences')->count(),
    ];

    $first = $snapshot();

    $this->seed(DatabaseSeeder::class);

    expect($snapshot())->toBe($first)
        ->and($first['facilities'])->toBe(8)
        ->and($first['drugs'])->toBeGreaterThanOrEqual(35)
        ->and($first['users'])->toBe(11);
});

it('keeps facility hierarchy consistent', function () {
    $this->seed(DatabaseSeeder::class);

    $dinkes = DB::table('facilities')->where('code', 'DINKES-01')->first();
    $pustu = DB::table('facilities')->where('code', 'PUSTU-01')->first();
    $pkm = DB::table('facilities')->where('code', 'PKM-01')->first();

    expect($dinkes->parent_id)->toBeNull()
        ->and($pustu->parent_id)->toBe($pkm->id)
        ->and($pkm->parent_id)->toBe($dinkes->id);
});

it('assigns rbac roles with facility scope', function () {
    $this->seed(DatabaseSeeder::class);

    $admin = DB::table('users')->where('email', 'admin@ruang-obat.test')->first();
    $pustu = DB::table('users')->where('email', 'operator.pustu@ruang-obat.test')->first();

    $adminScope = DB::table('model_has_roles')->where('model_id', $admin->id)->value('facility_scope');
    $pustuScope = DB::table('model_has_roles')->where('model_id', $pustu->id)->value('facility_scope');

    $adminPermissions = DB::table('model_has_roles')
        ->join('role_has_permissions', 'role_has_permissions.role_id', '=', 'model_has_roles.role_id')
        ->join('permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
        ->where('model_has_roles.model_id', $admin->id)
        ->pluck('permissions.name');

    $pustuPermissions = DB::table('model_has_roles')
        ->join('role_has_permissions', 'role_has_permissions.role_id', '=', 'model_has_roles.role_id')
        ->join('permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
        ->where('model_has_roles.model_id', $pustu->id)
        ->pluck('permissions.name');

    expect($adminScope)->toBe('ALL')
        ->and($pustuScope)->toBe('OWN')
        ->and($adminPermissions)->toContain('user.delete', 'purchase_order.approve', 'audit_trail.read')
        ->and($pustuPermissions)->toContain('usage.create', 'pustu_draft.create')
        ->and($pustuPermissions)->not->toContain('purchase_order.approve', 'user.delete');
});
