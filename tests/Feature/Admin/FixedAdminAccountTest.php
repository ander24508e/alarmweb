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

    public function test_seeder_always_restores_the_password_defined_in_code(): void
    {
        $this->seed(RoleSeeder::class);
        $this->owner()->forceFill(['password' => 'Otra-Clave#2027'])->save();

        $this->seed(RoleSeeder::class);

        $this->assertSame(1, User::query()->where('is_owner', true)->count());
        $this->assertTrue(Hash::check(RoleSeeder::OWNER_PASSWORD, $this->owner()->password));
    }

    public function test_seeder_keeps_the_same_hash_when_the_password_did_not_change(): void
    {
        $this->seed(RoleSeeder::class);
        $hash = $this->owner()->password;

        $this->seed(RoleSeeder::class);

        $this->assertSame($hash, $this->owner()->password);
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

    public function test_fixed_account_password_cannot_be_changed_from_the_panel(): void
    {
        $this->seed(RoleSeeder::class);

        $this->actingAs($this->owner())
            ->put('/admin/password', [
                'current_password' => RoleSeeder::OWNER_PASSWORD,
                'password' => 'Nueva-Clave#2027',
                'password_confirmation' => 'Nueva-Clave#2027',
            ])
            ->assertForbidden();

        $this->assertTrue(Hash::check(RoleSeeder::OWNER_PASSWORD, $this->owner()->password));
        $this->get('/admin/profile')->assertOk()->assertSee('definida en el código');
    }

    public function test_wrong_credentials_show_a_spanish_message(): void
    {
        $this->seed(RoleSeeder::class);

        $this->post('/admin/login', ['email' => RoleSeeder::OWNER_EMAIL, 'password' => 'incorrecta'])
            ->assertSessionHasErrors(['email' => 'El correo o la contraseña no son correctos.']);
    }

    public function test_fixed_admin_can_sign_in(): void
    {
        $this->seed(RoleSeeder::class);

        $this->post('/admin/login', ['email' => RoleSeeder::OWNER_EMAIL, 'password' => RoleSeeder::OWNER_PASSWORD])
            ->assertRedirect('/admin/dashboard');

        $this->assertAuthenticatedAs($this->owner());
    }
}
