<?php

namespace Database\Factories;

use App\Models\Role;
use App\Models\User;
use App\Support\Permissions\PermissionCatalog;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Cuenta fija del sistema (única): acceso total y protegida.
     */
    public function owner(): static
    {
        return $this->state(fn (array $attributes) => ['is_owner' => true])
            ->withRole(Role::ADMIN);
    }

    /**
     * Administrador: todos los permisos (CRUD).
     */
    public function admin(): static
    {
        return $this->withRole(Role::ADMIN);
    }

    /**
     * Usuario: solo lectura.
     */
    public function reader(): static
    {
        return $this->withRole(Role::USER);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['active' => false]);
    }

    public function withRole(string $role): static
    {
        return $this->afterCreating(function (User $user) use ($role): void {
            if (! Role::query()->where('name', $role)->exists()) {
                PermissionCatalog::sync();
            }

            $user->assignRole($role);
        });
    }
}
