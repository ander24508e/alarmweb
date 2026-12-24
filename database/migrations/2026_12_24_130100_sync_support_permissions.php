<?php

use App\Support\Permissions\PermissionCatalog;
use Illuminate\Database\Migrations\Migration;

/**
 * Crea los permisos del módulo Soporte con `migrate`: Administrador recibe
 * todos y Usuario recibe «Ver». Los permisos que los administradores ya
 * hayan activado o quitado al rol Usuario se conservan. En "testing" no se
 * aplica: las pruebas preparan sus propios roles.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (app()->environment('testing')) {
            return;
        }

        PermissionCatalog::sync();
    }

    public function down(): void
    {
        // Los permisos se mantienen al revertir.
    }
};
