<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use App\Support\Permissions\PermissionCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;

/**
 * Permisos, roles del sistema y cuenta administradora fija.
 *
 * Se ejecuta automáticamente en:
 *  - php artisan migrate --force         (migración sync_roles_and_fixed_admin)
 *  - php artisan migrate:fresh --seed    (migración + DatabaseSeeder)
 *  - cada arranque del contenedor        (deploy/entrypoint.sh)
 *
 * Es idempotente. No crea usuarios de prueba: solo la cuenta fija.
 * Las credenciales de la cuenta fija viven solo aquí, en el código: cada
 * ejecución restablece su nombre, correo, contraseña, estado y rol. Para
 * cambiarlas se editan estas constantes y se despliega; no hay que hacer
 * nada en la terminal ni en el panel.
 */
class RoleSeeder extends Seeder
{
    public const OWNER_NAME = 'Administrador CSCM-SD';

    public const OWNER_EMAIL = 'administrador@cscm-sd.gob.ec';

    public const OWNER_PASSWORD = 'Cscm.m1db8zn!3AjCgv3';

    public function run(): void
    {
        // Sincroniza permissions con config/permissions_catalog.php y los
        // roles del sistema: Administrador (todo) y Usuario (solo lectura).
        PermissionCatalog::sync();

        $owner = User::query()->where('is_owner', true)->first()
            ?? User::query()->where('email', self::OWNER_EMAIL)->first()
            ?? new User;

        // La contraseña siempre es la del código. Solo se vuelve a cifrar si
        // cambió, para no invalidar sesiones abiertas en cada arranque.
        if (! $owner->exists || ! Hash::check(self::OWNER_PASSWORD, (string) $owner->password)) {
            $owner->password = self::OWNER_PASSWORD;
        }

        $owner->forceFill([
            'name' => self::OWNER_NAME,
            'email' => self::OWNER_EMAIL,
            'is_owner' => true,
            'active' => true,
            'email_verified_at' => $owner->email_verified_at ?? now(),
        ])->save();

        $owner->syncRoles([Role::ADMIN]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->command?->info('Catálogo sincronizado ('.count(PermissionCatalog::names()).' permisos) y cuenta fija lista.');
    }
}
