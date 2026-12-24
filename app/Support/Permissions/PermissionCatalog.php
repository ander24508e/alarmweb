<?php

namespace App\Support\Permissions;

use App\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Lee config/permissions_catalog.php y mantiene la base de datos alineada
 * con él: permisos y roles del sistema (Administrador y Usuario).
 */
final class PermissionCatalog
{
    public const GUARD = 'web';

    /**
     * @return list<string>
     */
    public static function names(): array
    {
        $names = [];

        foreach (self::modules() as $module => $definition) {
            foreach ($definition['actions'] as $action) {
                $names[] = $module.'.'.$action;
            }
        }

        return $names;
    }

    /**
     * Permisos de solo lectura que recibe el rol Usuario.
     *
     * @return list<string>
     */
    public static function readOnlyNames(): array
    {
        $restricted = config('permissions_catalog.restricted_from_readers', []);

        return array_values(array_filter(
            self::names(),
            fn (string $name): bool => str_ends_with($name, '.view') && ! in_array(strtok($name, '.'), $restricted, true),
        ));
    }

    /**
     * @return array<string, array{label: string, actions: list<string>}>
     */
    public static function modules(): array
    {
        return config('permissions_catalog.modules', []);
    }

    /**
     * @return array<string, string>
     */
    public static function actions(): array
    {
        return config('permissions_catalog.actions', []);
    }

    /**
     * Sincroniza permisos y roles del sistema. Es idempotente: se puede
     * ejecutar en cada despliegue.
     */
    public static function sync(): void
    {
        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();

        $names = self::names();

        foreach ($names as $name) {
            Permission::query()->firstOrCreate(['name' => $name, 'guard_name' => self::GUARD]);
        }

        Permission::query()
            ->where('guard_name', self::GUARD)
            ->whereNotIn('name', $names)
            ->delete();

        $admin = Role::query()->firstOrCreate(['name' => Role::ADMIN, 'guard_name' => self::GUARD]);
        $admin->forceFill(['is_system' => true, 'description' => 'Acceso total: crea, edita y elimina en todos los módulos.'])->save();
        $admin->syncPermissions($names);

        $reader = Role::query()->firstOrCreate(['name' => Role::USER, 'guard_name' => self::GUARD]);
        $reader->forceFill(['is_system' => true, 'description' => 'Solo lectura: consulta el contenido sin modificarlo.'])->save();
        $reader->syncPermissions(self::readOnlyNames());

        $registrar->forgetCachedPermissions();
    }
}
