<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    /**
     * Crea la cuenta administradora fija o restablece su nombre y correo.
     * La contraseña solo se asigna al crearla: nunca se sobrescribe.
     */
    public function run(): void
    {
        $admin = User::query()->where('is_admin', true)->first();

        if ($admin === null) {
            User::query()->create([
                'name' => config('admin.name'),
                'email' => config('admin.email'),
                'password' => config('admin.initial_password'),
                'is_admin' => true,
                'email_verified_at' => now(),
            ]);

            return;
        }

        $admin->forceFill([
            'name' => config('admin.name'),
            'email' => config('admin.email'),
            'email_verified_at' => $admin->email_verified_at ?? now(),
        ])->save();
    }
}
