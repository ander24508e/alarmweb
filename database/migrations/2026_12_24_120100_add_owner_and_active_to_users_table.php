<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pasa de "una sola cuenta administradora" (is_admin) a roles:
 *  - is_owner marca la cuenta fija, protegida y única.
 *  - active permite desactivar cuentas sin borrarlas.
 * La cuenta que hoy tiene is_admin = true se convierte en la cuenta fija;
 * el RoleSeeder le asigna después el rol Administrador.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('is_owner')->default(false)->after('password');
            $table->boolean('active')->default(true)->after('is_owner');
        });

        DB::table('users')->where('is_admin', true)->update(['is_owner' => true]);

        DB::statement('DROP INDEX IF EXISTS users_single_admin_unique');

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('is_admin');
        });

        DB::statement('CREATE UNIQUE INDEX users_single_owner_unique ON users (is_owner) WHERE is_owner = true');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS users_single_owner_unique');

        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('is_admin')->default(false)->after('password');
        });

        DB::table('users')->where('is_owner', true)->update(['is_admin' => true]);

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['is_owner', 'active']);
        });

        DB::statement('CREATE UNIQUE INDEX users_single_admin_unique ON users (is_admin) WHERE is_admin = true');
    }
};
