<?php

namespace App\Support\Permissions;

use App\Models\Role;
use App\Models\User;

/**
 * Reglas entre cuentas, además de los permisos de cada rol:
 *
 *  - La cuenta fija no se elimina, no se desactiva y no pierde el rol
 *    Administrador. Su nombre y correo los fija el RoleSeeder.
 *  - Todos los administradores tienen los mismos permisos que la cuenta
 *    fija, pero solo la cuenta fija puede eliminar a otro administrador
 *    (ni desactivarlo, ni quitarle el rol, ni cambiar su contraseña, que
 *    serían formas de eliminarlo).
 *  - Nadie se elimina, se desactiva ni se cambia el rol a sí mismo.
 *  - Nadie puede otorgar un rol con permisos que él mismo no tiene.
 */
final class AccountRules
{
    public static function canEdit(User $actor, User $target): bool
    {
        if ($target->isOwner()) {
            return false;
        }

        return $actor->can('users.update');
    }

    public static function canDelete(User $actor, User $target): bool
    {
        if ($target->isOwner() || $actor->is($target) || ! $actor->can('users.delete')) {
            return false;
        }

        return ! $target->hasRole(Role::ADMIN) || $actor->isOwner();
    }

    /**
     * Rol, estado y contraseña: cambiarlos equivale a quitarle el acceso.
     */
    public static function canChangeAccess(User $actor, User $target): bool
    {
        if (! self::canEdit($actor, $target) || $actor->is($target)) {
            return false;
        }

        return ! $target->hasRole(Role::ADMIN) || $actor->isOwner();
    }

    public static function canAssign(User $actor, Role $role): bool
    {
        if ($actor->isOwner()) {
            return true;
        }

        $granted = $actor->getAllPermissions()->pluck('name');

        return $role->permissions->pluck('name')->diff($granted)->isEmpty();
    }

    /**
     * Un rol personalizado solo puede incluir permisos que el actor tiene.
     *
     * @param  list<string>  $permissions
     */
    public static function canGrant(User $actor, array $permissions): bool
    {
        if ($actor->isOwner()) {
            return true;
        }

        return collect($permissions)->diff($actor->getAllPermissions()->pluck('name'))->isEmpty();
    }
}
