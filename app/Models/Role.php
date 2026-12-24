<?php

namespace App\Models;

use Spatie\Permission\Models\Role as SpatieRole;

/**
 * Rol del panel. Administrador y Usuario son roles del sistema: no se
 * renombran, no se eliminan y sus permisos los fija el catálogo.
 */
class Role extends SpatieRole
{
    public const ADMIN = 'Administrador';

    public const USER = 'Usuario';

    protected function casts(): array
    {
        return ['is_system' => 'boolean'];
    }

    public function isAdministrator(): bool
    {
        return $this->name === self::ADMIN;
    }
}
