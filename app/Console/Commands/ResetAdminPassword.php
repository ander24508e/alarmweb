<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class ResetAdminPassword extends Command
{
    protected $signature = 'admin:password';

    protected $description = 'Cambia la contraseña de la cuenta administradora fija (el nombre y el correo no se modifican).';

    public function handle(): int
    {
        $admin = User::query()->where('is_admin', true)->first();

        if ($admin === null) {
            $this->components->error('No existe la cuenta administradora. Ejecuta: php artisan db:seed --class=AdminUserSeeder');

            return self::FAILURE;
        }

        $this->components->info("Cuenta: {$admin->email}");

        $password = (string) $this->secret('Nueva contraseña (mínimo 12 caracteres)');
        $confirmation = (string) $this->secret('Confirma la contraseña');

        $validator = Validator::make([
            'password' => $password,
            'password_confirmation' => $confirmation,
        ], [
            'password' => ['required', 'confirmed', Password::min(12)->letters()->mixedCase()->numbers()->symbols()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->components->error($message);
            }

            return self::FAILURE;
        }

        $admin->update(['password' => $password]);

        activity('security')->causedBy($admin)->log('Contraseña restablecida desde la consola.');

        $this->components->info('Contraseña actualizada.');

        return self::SUCCESS;
    }
}
