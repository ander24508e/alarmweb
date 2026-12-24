<?php

namespace Tests\Feature\Admin;

use App\Models\ContentItem;
use App\Models\Redirect;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RolesAndPermissionsTest extends TestCase
{
    use RefreshDatabase;

    private function news(): ContentItem
    {
        return ContentItem::query()->create(['type' => 'news', 'title' => 'Simulacro', 'slug' => 'simulacro', 'status' => 'published']);
    }

    // ---------- Rol Usuario: solo lectura ----------

    public function test_reader_can_open_every_read_screen(): void
    {
        $item = $this->news();
        $this->actingAs(User::factory()->reader()->create());

        foreach (['/admin/dashboard', '/admin/contenido/news', '/admin/contenido/news/'.$item->id.'/detalle',
            '/admin/multimedia', '/admin/redirecciones', '/admin/configuracion', '/admin/configuracion/apariencia', '/admin/profile'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_reader_cannot_write_anywhere(): void
    {
        $item = $this->news();
        $link = Redirect::query()->create(['slug' => 'talleres', 'destination' => '/capacitaciones', 'is_active' => true]);
        $this->actingAs(User::factory()->reader()->create());

        $this->get('/admin/contenido/news/crear')->assertForbidden();
        $this->get('/admin/contenido/news/'.$item->id.'/editar')->assertForbidden();
        $this->post('/admin/contenido/news', ['title' => 'X', 'slug' => 'x', 'status' => 'draft'])->assertForbidden();
        $this->put('/admin/contenido/news/'.$item->id, ['title' => 'X', 'slug' => 'simulacro', 'status' => 'draft'])->assertForbidden();
        $this->delete('/admin/contenido/news/'.$item->id)->assertForbidden();
        $this->post('/admin/multimedia', [])->assertForbidden();
        $this->post('/admin/redirecciones', ['slug' => 'nuevo', 'destination' => '/'])->assertForbidden();
        $this->get('/admin/redirecciones?edit='.$link->id)->assertForbidden();
        $this->delete('/admin/redirecciones/'.$link->id)->assertForbidden();
        $this->put('/admin/configuracion', [])->assertForbidden();
        $this->put('/admin/configuracion/apariencia', [])->assertForbidden();

        $this->assertDatabaseHas('content_items', ['id' => $item->id, 'deleted_at' => null]);
        $this->assertDatabaseHas('redirects', ['id' => $link->id]);
    }

    public function test_reader_sees_no_write_buttons(): void
    {
        $item = $this->news();
        $this->actingAs(User::factory()->reader()->create());

        $this->get('/admin/contenido/news/'.$item->id.'/detalle')
            ->assertOk()
            ->assertDontSee('data-detail-edit', false)
            ->assertDontSee('Enviar a la papelera');

        $this->get('/admin/contenido/news')->assertDontSee('data-shortcut="create"', false);
        $this->get('/admin/configuracion')->assertDontSee('Guardar configuración');
    }

    public function test_reader_cannot_manage_users_or_roles(): void
    {
        $this->actingAs(User::factory()->reader()->create());

        $this->get('/admin/usuarios')->assertForbidden();
        $this->get('/admin/roles')->assertForbidden();
        $this->post('/admin/usuarios', [])->assertForbidden();
        $this->post('/admin/roles', [])->assertForbidden();
    }

    // ---------- Administradores ----------

    public function test_administrator_can_create_users_with_a_role(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $reader = Role::findByName(Role::USER);

        $this->get('/admin/usuarios')->assertOk();
        $this->get('/admin/roles')->assertOk();

        $this->post('/admin/usuarios', [
            'name' => 'Lectora',
            'email' => 'lectora@example.com',
            'role_id' => $reader->id,
            'password' => 'Lectora-Clave#2027',
            'password_confirmation' => 'Lectora-Clave#2027',
            'active' => '1',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $user = User::query()->where('email', 'lectora@example.com')->sole();
        $this->assertTrue($user->hasRole(Role::USER));
        $this->assertTrue($user->active);
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_administrator_can_create_another_administrator(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->post('/admin/usuarios', [
            'name' => 'Segundo admin',
            'email' => 'admin2@example.com',
            'role_id' => Role::findByName(Role::ADMIN)->id,
            'password' => 'Admin-Clave#2027',
            'password_confirmation' => 'Admin-Clave#2027',
            'active' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(User::query()->where('email', 'admin2@example.com')->sole()->hasRole(Role::ADMIN));
    }

    public function test_administrator_can_delete_readers_but_not_other_administrators(): void
    {
        $admin = User::factory()->admin()->create();
        $otherAdmin = User::factory()->admin()->create();
        $reader = User::factory()->reader()->create();
        $this->actingAs($admin);

        $this->delete('/admin/usuarios/'.$reader->id)->assertRedirect();
        $this->assertModelMissing($reader);

        $this->delete('/admin/usuarios/'.$otherAdmin->id)->assertSessionHasErrors('user');
        $this->assertModelExists($otherAdmin);
    }

    public function test_administrator_cannot_demote_or_deactivate_another_administrator(): void
    {
        $otherAdmin = User::factory()->admin()->create(['name' => 'Otro']);
        $this->actingAs(User::factory()->admin()->create());

        $this->put('/admin/usuarios/'.$otherAdmin->id, [
            'name' => 'Otro renombrado',
            'email' => $otherAdmin->email,
            'role_id' => Role::findByName(Role::USER)->id,
            'active' => '0',
            'password' => 'Cambiada-Clave#2027',
            'password_confirmation' => 'Cambiada-Clave#2027',
        ])->assertSessionHasNoErrors();

        $otherAdmin->refresh();
        $this->assertSame('Otro renombrado', $otherAdmin->name);
        $this->assertTrue($otherAdmin->hasRole(Role::ADMIN));
        $this->assertTrue($otherAdmin->active);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('password', $otherAdmin->password));
    }

    public function test_nobody_can_delete_their_own_account(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->delete('/admin/usuarios/'.$admin->id)->assertSessionHasErrors('user');
        $this->assertModelExists($admin);
    }

    // ---------- Cuenta fija ----------

    public function test_fixed_account_can_delete_other_administrators(): void
    {
        $owner = User::factory()->owner()->create();
        $otherAdmin = User::factory()->admin()->create();

        $this->actingAs($owner)->delete('/admin/usuarios/'.$otherAdmin->id)->assertSessionHasNoErrors();
        $this->assertModelMissing($otherAdmin);
    }

    public function test_fixed_account_cannot_be_deleted_or_edited_by_anyone(): void
    {
        $owner = User::factory()->owner()->create();
        $this->actingAs(User::factory()->admin()->create());

        $this->delete('/admin/usuarios/'.$owner->id)->assertSessionHasErrors('user');
        $this->put('/admin/usuarios/'.$owner->id, ['name' => 'X', 'email' => 'x@example.com'])->assertForbidden();
        $this->get('/admin/usuarios?edit='.$owner->id)->assertForbidden();

        $this->actingAs($owner)->delete('/admin/usuarios/'.$owner->id)->assertSessionHasErrors('user');
        $this->assertModelExists($owner);
        $this->assertTrue($owner->fresh()->hasRole(Role::ADMIN));
    }

    public function test_deactivated_account_is_signed_out(): void
    {
        $reader = User::factory()->reader()->create();
        $this->actingAs($reader)->get('/admin/dashboard')->assertOk();

        $reader->forceFill(['active' => false])->save();

        $this->get('/admin/dashboard')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    // ---------- Roles ----------

    public function test_administrator_can_create_a_custom_role_and_assign_it(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->post('/admin/roles', [
            'name' => 'Editor',
            'description' => 'Publica contenido',
            'permissions' => ['content.view', 'content.create', 'content.update'],
        ])->assertSessionHasNoErrors();

        $editorRole = Role::findByName('Editor');
        $this->assertFalse($editorRole->is_system);
        $this->assertEqualsCanonicalizing(['content.view', 'content.create', 'content.update'], $editorRole->permissions->pluck('name')->all());

        $editor = User::factory()->withRole('Editor')->create();
        $this->actingAs($editor)->get('/admin/contenido/news/crear')->assertOk();
        $this->actingAs($editor)->get('/admin/multimedia')->assertForbidden();
    }

    public function test_system_roles_cannot_be_edited_or_deleted(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $reader = Role::findByName(Role::USER);

        $this->put('/admin/roles/'.$reader->id, ['name' => 'Otro', 'permissions' => ['users.delete']])->assertForbidden();
        $this->delete('/admin/roles/'.$reader->id)->assertSessionHasErrors('role');
        $this->post('/admin/roles', ['name' => Role::ADMIN])->assertSessionHasErrors('name');

        $this->assertFalse(Role::findByName(Role::USER)->hasPermissionTo('users.delete'));
    }

    public function test_role_with_users_cannot_be_deleted(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->post('/admin/roles', ['name' => 'Editor', 'permissions' => ['content.view']]);
        User::factory()->withRole('Editor')->create();

        $this->delete('/admin/roles/'.Role::findByName('Editor')->id)->assertSessionHasErrors('role');
        $this->assertNotNull(Role::query()->where('name', 'Editor')->first());
    }

    public function test_custom_roles_cannot_grant_permissions_their_creator_lacks(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->post('/admin/roles', ['name' => 'Gestor', 'permissions' => ['roles.view', 'roles.create', 'content.view']]);

        $this->actingAs(User::factory()->withRole('Gestor')->create())
            ->post('/admin/roles', ['name' => 'Escalada', 'permissions' => ['users.delete']])
            ->assertSessionHasErrors('permissions');

        $this->assertNull(Role::query()->where('name', 'Escalada')->first());
    }
}
