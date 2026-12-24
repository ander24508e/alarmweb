<?php

use Database\Seeders\RoleSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * Ejecuta el RoleSeeder también con `migrate --force`, que no corre
 * seeders: sincroniza permisos, roles del sistema y la cuenta fija. Las
 * pruebas crean sus propias cuentas, por eso no se aplica en "testing".
 */
return new class extends Migration
{
    public function up(): void
    {
        if (app()->environment('testing')) {
            return;
        }

        (new RoleSeeder)->run();
    }

    public function down(): void
    {
        // Los roles y la cuenta fija no se eliminan al revertir.
    }
};
