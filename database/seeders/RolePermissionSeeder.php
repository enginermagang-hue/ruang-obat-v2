<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/**
 * Role & permission mengikuti matriks RBAC PRD §4.
 * Nama permission: "<modul>.<aksi>" — Inggris, label Indonesia hanya di UI.
 */
class RolePermissionSeeder extends Seeder
{
    /**
     * @var array<string, array<int, string>>
     */
    public const ROLES = [
        'admin_dinas' => [
            'fund_source:*', 'budget:*', 'drug:*', 'supplier:*', 'facility:*', 'user:*', 'role:*',
            'forecast:read', 'forecast:train', 'rko:read', 'rko:verify', 'purchase_order:read', 'purchase_order:approve',
            'budget_realization:read', 'budget_realization:approve', 'receipt:read', 'stock_request:read',
            'distribution:read', 'bast:read', 'usage:read', 'usage:void', 'lplpo:read', 'lplpo:approve',
            'stock:read', 'stock_ledger:read', 'opname:read', 'opname:approve',
            'return:read', 'return:approve', 'destruction:read', 'destruction:approve',
            'audit_trail:read', 'report:read', 'report:export',
        ],
        'kepala_gudang' => [
            'fund_source:read', 'budget:read', 'drug:read', 'supplier:read', 'facility:read',
            'forecast:read', 'forecast:train', 'rko:read', 'rko:create', 'rko:update',
            'purchase_order:read', 'budget_realization:read', 'receipt:read', 'receipt:create', 'receipt:update', 'receipt:delete', 'receipt:verify',
            'stock_request:read', 'stock_request:approve', 'distribution:read', 'distribution:create', 'distribution:update', 'distribution:approve',
            'bast:read', 'usage:read', 'usage:create', 'usage:update', 'usage:void', 'lplpo:read',
            'stock:read', 'stock_ledger:read', 'opname:read', 'opname:create', 'opname:update', 'opname:delete',
            'return:read', 'return:create', 'return:update', 'destruction:read', 'destruction:create', 'destruction:update',
            'audit_trail:read', 'report:read', 'report:export',
        ],
        'petugas_gudang' => [
            'drug:read', 'supplier:read', 'facility:read', 'budget:read',
            'receipt:read', 'receipt:create', 'receipt:update', 'receipt:delete',
            'stock_request:read', 'distribution:read', 'stock:read', 'stock_ledger:read',
            'opname:read', 'opname:create', 'opname:update', 'opname:delete', 'usage:read', 'usage:create', 'report:read',
        ],
        'apoteker_pj' => [
            'fund_source:read', 'budget:read', 'drug:read', 'supplier:read', 'facility:read',
            'forecast:read', 'forecast:train', 'rko:read', 'rko:create', 'rko:update',
            'purchase_order:read', 'purchase_order:create', 'purchase_order:update', 'purchase_order:delete',
            'stock_request:read', 'stock_request:create', 'stock_request:update', 'stock_request:delete', 'stock_request:approve',
            'distribution:read', 'distribution:create', 'distribution:update', 'bast:read', 'bast:create', 'bast:approve', 'receipt:read', 'receipt:create', 'receipt:update', 'receipt:delete', 'receipt:verify',
            'usage:read', 'usage:create', 'usage:update', 'usage:void',
            'lplpo:read', 'lplpo:create', 'lplpo:update', 'lplpo:approve',
            'stock:read', 'stock_ledger:read',
            'opname:read', 'opname:create', 'opname:update', 'opname:delete', 'opname:approve',
            'return:read', 'return:create', 'return:update', 'destruction:read', 'destruction:create', 'destruction:update',
            'pustu_draft:read', 'report:read', 'report:export',
        ],
        'pembuat_po' => [
            'fund_source:read', 'budget:read', 'drug:read', 'supplier:read',
            'purchase_order:read', 'purchase_order:create', 'purchase_order:update', 'purchase_order:delete',
            'rko:read', 'report:read',
        ],
        'penyetuju_po' => [
            'fund_source:read', 'budget:read', 'budget:approve', 'drug:read', 'supplier:read',
            'purchase_order:read', 'purchase_order:approve', 'receipt:read', 'receipt:verify', 'report:read',
        ],
        'operator_pkm' => [
            'drug:read', 'facility:read', 'forecast:read', 'rko:read',
            'stock_request:read', 'stock_request:create', 'stock_request:update', 'stock_request:delete',
            'usage:read', 'usage:create', 'usage:update',
            'lplpo:read', 'lplpo:create', 'lplpo:update',
            'opname:read', 'opname:create', 'opname:update', 'opname:delete',
            'stock:read', 'stock_ledger:read', 'report:read',
        ],
        'operator_pustu' => [
            'drug:read', 'facility:read', 'forecast:read',
            'stock_request:read', 'stock_request:create', 'stock_request:update', 'stock_request:delete',
            'usage:read', 'usage:create', 'usage:update',
            'lplpo:read', 'lplpo:create', 'lplpo:update',
            'pustu_draft:read', 'pustu_draft:create', 'pustu_draft:update',
            'opname:read', 'opname:create', 'opname:update', 'opname:delete',
            'lplpo:read', 'lplpo:create', 'lplpo:update',
            'bast:read', 'bast:create',
            'stock:read', 'stock_ledger:read',
        ],
    ];

    /**
     * @var array<string, array<int, string>>
     */
    public const PERMISSIONS = [
        'fund_source' => ['read', 'create', 'update', 'delete'],
        'budget' => ['read', 'create', 'update', 'delete', 'approve'],
        'drug' => ['read', 'create', 'update', 'delete'],
        'supplier' => ['read', 'create', 'update', 'delete'],
        'facility' => ['read', 'create', 'update', 'delete'],
        'user' => ['read', 'create', 'update', 'delete', 'whitelist'],
        'role' => ['read', 'create', 'update', 'delete'],
        'forecast' => ['read', 'train'],
        'rko' => ['read', 'create', 'update', 'submit', 'verify'],
        'purchase_order' => ['read', 'create', 'update', 'delete', 'approve'],
        'budget_realization' => ['read', 'approve'],
        'receipt' => ['read', 'create', 'update', 'delete', 'verify'],
        'stock_request' => ['read', 'create', 'update', 'delete', 'approve'],
        'distribution' => ['read', 'create', 'update', 'approve'],
        'bast' => ['read', 'create', 'approve'],
        'usage' => ['read', 'create', 'update', 'void'],
        'lplpo' => ['read', 'create', 'update', 'submit', 'approve'],
        'stock' => ['read'],
        'stock_ledger' => ['read'],
        'opname' => ['read', 'create', 'update', 'delete', 'approve'],
        'return' => ['read', 'create', 'update', 'approve'],
        'destruction' => ['read', 'create', 'update', 'approve'],
        'audit_trail' => ['read'],
        'report' => ['read', 'export'],
        'pustu_draft' => ['read', 'create', 'update'],
    ];

    public function run(): void
    {
        $now = now();
        $guard = 'web';

        foreach (self::PERMISSIONS as $module => $actions) {
            foreach ($actions as $action) {
                DB::table('permissions')->updateOrInsert(
                    ['name' => "{$module}.{$action}", 'guard_name' => $guard],
                    ['updated_at' => $now, 'created_at' => $now]
                );
            }
        }

        foreach (array_keys(self::ROLES) as $role) {
            DB::table('roles')->updateOrInsert(
                ['name' => $role, 'guard_name' => $guard],
                ['updated_at' => $now, 'created_at' => $now]
            );
        }

        $permissionIds = DB::table('permissions')->pluck('id', 'name');

        foreach (self::ROLES as $role => $patterns) {
            $roleId = DB::table('roles')->where('name', $role)->where('guard_name', $guard)->value('id');

            if ($roleId === null) {
                continue;
            }

            $names = [];

            foreach ($patterns as $pattern) {
                [$module, $action] = explode(':', $pattern);

                $names = $action === '*'
                    ? array_merge($names, array_map(fn (string $a): string => "{$module}.{$a}", self::PERMISSIONS[$module]))
                    : [...$names, "{$module}.{$action}"];
            }

            $ids = collect($names)->unique()->map(fn (string $name): ?int => $permissionIds[$name] ?? null)->filter()->values();

            DB::table('role_has_permissions')->where('role_id', $roleId)->delete();

            $rows = $ids->map(fn (int $permissionId): array => [
                'permission_id' => $permissionId,
                'role_id' => $roleId,
            ])->all();

            if ($rows !== []) {
                DB::table('role_has_permissions')->insert($rows);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
