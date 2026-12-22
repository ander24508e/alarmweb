<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FixedAdminAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_the_fixed_admin_account(): void
    {
        $this->seed(AdminUserSeeder::class);

        $admin = User::query()->where('is_admin', true)->sole();

        $this->assertSame(config('admin.name'), $admin->name);
        $this->assertSame(config('admin.email'), $admin->email);
        $this->assertTrue(Hash::check(config('admin.initial_password'), $admin->password));
        $this->assertNotNull($admin->email_verified_at);
    }

    public function test_seeder_never_overwrites_a_changed_password(): void
    {
        $this->seed(AdminUserSeeder::class);
        $admin = User::query()->where('is_admin', true)->sole();
        $admin->update(['password' => 'Nueva-Clave#2027']);

        $this->seed(AdminUserSeeder::class);

        $this->assertSame(1, User::query()->where('is_admin', true)->count());
        $this->assertTrue(Hash::check('Nueva-Clave#2027', $admin->fresh()->password));
    }

    public function test_seeder_restores_fixed_name_and_email(): void
    {
        User::factory()->admin()->create(['name' => 'Otro', 'email' => 'otro@example.com']);

        $this->seed(AdminUserSeeder::class);

        $admin = User::query()->where('is_admin', true)->sole();
        $this->assertSame(config('admin.name'), $admin->name);
        $this->assertSame(config('admin.email'), $admin->email);
    }

    public function test_console_command_changes_only_the_password(): void
    {
        $this->seed(AdminUserSeeder::class);

        $this->artisan('admin:password')
            ->expectsQuestion('Nueva contraseña (mínimo 12 caracteres)', 'Consola-Clave#2027')
            ->expectsQuestion('Confirma la contraseña', 'Consola-Clave#2027')
            ->assertSuccessful();

        $admin = User::query()->where('is_admin', true)->sole();
        $this->assertTrue(Hash::check('Consola-Clave#2027', $admin->password));
        $this->assertSame(config('admin.email'), $admin->email);
    }

    public function test_console_command_rejects_weak_passwords(): void
    {
        $this->seed(AdminUserSeeder::class);

        $this->artisan('admin:password')
            ->expectsQuestion('Nueva contraseña (mínimo 12 caracteres)', 'corta')
            ->expectsQuestion('Confirma la contraseña', 'corta')
            ->assertFailed();

        $admin = User::query()->where('is_admin', true)->sole();
        $this->assertTrue(Hash::check(config('admin.initial_password'), $admin->password));
    }
}
