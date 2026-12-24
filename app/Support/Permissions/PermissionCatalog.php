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
        $restricted = self::restrictedFromReaders();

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
     * Módulos cuyos permisos nunca puede tener el rol Usuario.
     *
     * @return list<string>
     */
    public static function restrictedFromReaders(): array
    {
        return config('permissions_catalog.restricted_from_readers', []);
    }

    /**
     * ¿El rol Usuario puede recibir este permiso?
     */
    public static function grantableToReaders(string $permission): bool
    {
        return in_array($permission, self::names(), true)
            && ! in_array(strtok($permission, '.'), self::restrictedFromReaders(), true);
    }

    /**
     * Sincroniza permisos y roles del sistema. Es idempotente: se puede
     * ejecutar en cada despliegue.
     *
     * - Administrador: siempre tiene todos los permisos.
     * - Usuario: recibe los permisos de lectura solo al crearse el rol o
     *   cuando aparece un permiso de lectura nuevo en el catálogo. Lo que los
     *   administradores activen o quiten con un clic se respeta en cada
     *   despliegue. Los permisos de módulos bloqueados se le quitan siempre.
     */
    public static function sync(): void
    {
        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();

        $names = self::names();
        $created = [];

        foreach ($names as $name) {
            $permission = Permission::query()->firstOrCreate(['name' => $name, 'guard_name' => self::GUARD]);

            if ($permission->wasRecentlyCreated) {
                $created[] = $name;
            }
        }

        Permission::query()
            ->where('guard_name', self::GUARD)
            ->whereNotIn('name', $names)
            ->delete();

        $admin = Role::query()->firstOrCreate(['name' => Role::ADMIN, 'guard_name' => self::GUARD]);
        $admin->forceFill(['is_system' => true, 'description' => 'Acceso total: crea, edita y elimina en todos los módulos.'])->save();
        $admin->syncPermissions($names);

        $reader = Role::query()->firstOrCreate(['name' => Role::USER, 'guard_name' => self::GUARD]);
        $reader->forceFill(['is_system' => true, 'description' => 'Por defecto solo consulta. Sus permisos se activan con un clic.'])->save();

        $defaults = $reader->wasRecentlyCreated
            ? self::readOnlyNames()
            : array_values(array_intersect(self::readOnlyNames(), $created));

        $registrar->forgetCachedPermissions();
        $reader->load('permissions');

        $current = $reader->permissions->pluck('name')
            ->merge($defaults)
            ->filter(fn (string $name): bool => self::grantableToReaders($name))
            ->unique()
            ->values()
            ->all();

        $reader->syncPermissions($current);

        $registrar->forgetCachedPermissions();
    }
}
