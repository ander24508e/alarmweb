<?php

use Database\Seeders\AdminUserSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * Garantiza la cuenta administradora fija también con `migrate --force`,
 * que no ejecuta seeders. Las pruebas automatizadas crean sus propias
 * cuentas, por eso no se aplica en el entorno "testing".
 */
return new class extends Migration
{
    public function up(): void
    {
        if (app()->environment('testing')) {
            return;
        }

        (new AdminUserSeeder)->run();
    }

    public function down(): void
    {
        // La cuenta no se elimina al revertir: el portal siempre necesita su administrador.
    }
};
