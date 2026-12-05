<?php

namespace App\Support;

use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;

/**
 * Katalog permission dari seeder, dilengkapi label dan deskripsi UI.
 *
 * Nama permission tetap "<modul>.<aksi>" (Inggris); copy Indonesia hanya di lang.
 */
final class PermissionCatalog
{
    /**
     * @return array<int, array{module: string, label: string, permissions: array<int, array{name: string, label: string, description: string}>}>
     */
    public static function groups(): array
    {
        return Permission::query()
            ->where('guard_name', 'web')
            ->orderBy('name')
            ->pluck('name')
            ->groupBy(fn (string $name): string => strstr($name, '.', true) ?: $name)
            ->sortKeys()
            ->map(function ($names, string $module): array {
                $phrase = self::modulePhrase($module);

                return [
                    'module' => $module,
                    'label' => Str::ucfirst($phrase),
                    'permissions' => $names
                        ->map(fn (string $name): array => self::describe($name, $phrase))
                        ->values()
                        ->all(),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return array{name: string, label: string, description: string}
     */
    private static function describe(string $name, string $modulePhrase): array
    {
        $action = str_contains($name, '.') ? Str::after($name, '.') : '';
        $key = 'administration.roles.permissions.actions.'.$action;

        return [
            'name' => $name,
            'label' => Lang::has($key.'.label') ? __($key.'.label') : Str::headline($action),
            'description' => Lang::has($key.'.description')
                ? str_replace(':module', $modulePhrase, __($key.'.description'))
                : '',
        ];
    }

    private static function modulePhrase(string $module): string
    {
        $key = 'administration.roles.permissions.modules.'.$module;

        return Lang::has($key) ? __($key) : Str::headline($module);
    }
}
