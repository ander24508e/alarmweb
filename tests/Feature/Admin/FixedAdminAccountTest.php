<?php

namespace Tests\Feature\Admin;

use App\Models\Role;
use App\Models\User;
use App\Support\Permissions\PermissionCatalog;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class FixedAdminAccountTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        return User::query()->where('is_owner', true)->sole();
    }

    public function test_seeder_creates_only_the_fixed_admin_account_with_the_administrator_role(): void
    {
        $this->seed(RoleSeeder::class);

        $admin = $this->owner();

        $this->assertSame(1, User::query()->count());
        $this->assertSame(RoleSeeder::OWNER_NAME, $admin->name);
        $this->assertSame(RoleSeeder::OWNER_EMAIL, $admin->email);
        $this->assertTrue(Hash::check(RoleSeeder::OWNER_PASSWORD, $admin->password));
        $this->assertNotNull($admin->email_verified_at);
        $this->assertTrue($admin->active);
        $this->assertTrue($admin->hasRole(Role::ADMIN));
    }

    public function test_seeder_syncs_the_permission_catalog_and_system_roles(): void
    {
        Permission::query()->create(['name' => 'obsoleto.view', 'guard_name' => 'web']);

        $this->seed(RoleSeeder::class);
        $this->seed(RoleSeeder::class);

        $this->assertEqualsCanonicalizing(PermissionCatalog::names(), Permission::query()->pluck('name')->all());
        $this->assertSame(2, Role::query()->count());

        $admin = Role::findByName(Role::ADMIN);
        $reader = Role::findByName(Role::USER);

        $this->assertTrue($admin->is_system);
        $this->assertTrue($reader->is_system);
        $this->assertCount(count(PermissionCatalog::names()), $admin->permissions);
        $this->assertEqualsCanonicalizing(PermissionCatalog::readOnlyNames(), $reader->permissions->pluck('name')->all());
        $this->assertFalse($reader->hasPermissionTo('users.view'));
    }

    public function test_seeder_never_overwrites_a_changed_password(): void
    {
        $this->seed(RoleSeeder::class);
        $this->owner()->update(['password' => 'Nueva-Clave#2027']);

        $this->seed(RoleSeeder::class);

        $this->assertSame(1, User::query()->where('is_owner', true)->count());
        $this->assertTrue(Hash::check('Nueva-Clave#2027', $this->owner()->password));
    }

    public function test_seeder_restores_fixed_name_email_state_and_role(): void
    {
        $this->seed(RoleSeeder::class);
        $owner = $this->owner();
        $owner->forceFill(['name' => 'Otro', 'email' => 'otro@example.com', 'active' => false])->save();
        $owner->syncRoles([Role::USER]);

        $this->seed(RoleSeeder::class);

        $owner = $this->owner();
        $this->assertSame(RoleSeeder::OWNER_NAME, $owner->name);
        $this->assertSame(RoleSeeder::OWNER_EMAIL, $owner->email);
        $this->assertTrue($owner->active);
        $this->assertSame([Role::ADMIN], $owner->getRoleNames()->all());
    }

    public function test_console_command_changes_only_the_password(): void
    {
        $this->seed(RoleSeeder::class);

        $this->artisan('admin:password')
            ->expectsQuestion('Nueva contraseña (mínimo 12 caracteres)', 'Consola-Clave#2027')
            ->expectsQuestion('Confirma la contraseña', 'Consola-Clave#2027')
            ->assertSuccessful();

        $this->assertTrue(Hash::check('Consola-Clave#2027', $this->owner()->password));
        $this->assertSame(RoleSeeder::OWNER_EMAIL, $this->owner()->email);
    }

    public function test_console_command_rejects_weak_passwords(): void
    {
        $this->seed(RoleSeeder::class);

        $this->artisan('admin:password')
            ->expectsQuestion('Nueva contraseña (mínimo 12 caracteres)', 'corta')
            ->expectsQuestion('Confirma la contraseña', 'corta')
            ->assertFailed();

        $this->assertTrue(Hash::check(RoleSeeder::OWNER_PASSWORD, $this->owner()->password));
    }

    public function test_fixed_admin_can_sign_in(): void
    {
        $this->seed(RoleSeeder::class);

        $this->post('/admin/login', ['email' => RoleSeeder::OWNER_EMAIL, 'password' => RoleSeeder::OWNER_PASSWORD])
            ->assertRedirect('/admin/dashboard');

        $this->assertAuthenticatedAs($this->owner());
    }
}
