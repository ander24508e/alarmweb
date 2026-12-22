<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Cuenta administradora fija del portal.
 *
 * Se ejecuta automáticamente en:
 *  - php artisan migrate --force         (migración create_fixed_admin_account)
 *  - php artisan migrate:fresh --seed    (migración + DatabaseSeeder)
 *  - php artisan db:seed                 (DatabaseSeeder)
 *
 * Una base nueva siempre arranca con estas mismas credenciales. En una base
 * existente el seeder solo restablece el nombre y el correo: la contraseña
 * que el administrador haya cambiado desde "Mi cuenta" o con
 * `php artisan admin:password` se conserva.
 */
class AdminUserSeeder extends Seeder
{
    public const NAME = 'Administrador CSCM-SD';

    public const EMAIL = 'admin@cscm-sd.local';

    public const PASSWORD = 'CscmSD-Admin#2026';

    public function run(): void
    {
        $admin = User::query()->where('is_admin', true)->first();

        if ($admin === null) {
            User::query()->create([
                'name' => self::NAME,
                'email' => self::EMAIL,
                'password' => self::PASSWORD,
                'is_admin' => true,
                'email_verified_at' => now(),
            ]);

            return;
        }

        $admin->forceFill([
            'name' => self::NAME,
            'email' => self::EMAIL,
            'email_verified_at' => $admin->email_verified_at ?? now(),
        ])->save();
    }
}
