<?php

namespace Tests\Feature\Admin;

use App\Models\Redirect;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RedirectAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrator_can_create_a_safe_short_link(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post('/admin/redirecciones', [
                'slug' => 'talleres',
                'destination' => '/capacitaciones',
                'description' => 'Inscripción a talleres',
                'is_active' => '1',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/admin/redirecciones');

        $this->assertDatabaseHas('redirects', ['slug' => 'talleres', 'is_active' => 1]);
        $this->get('/r/talleres')->assertRedirect('/capacitaciones');
    }

    public function test_short_link_rejects_external_http_and_protocol_relative_destinations(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/admin/redirecciones', [
            'slug' => 'inseguro',
            'destination' => 'http://example.org',
        ])->assertSessionHasErrors('destination');

        $this->post('/admin/redirecciones', [
            'slug' => 'protocolo',
            'destination' => '//evil.example',
        ])->assertSessionHasErrors('destination');

        $this->post('/admin/redirecciones', [
            'slug' => 'admin',
            'destination' => '/admin/login',
        ])->assertSessionHasErrors('destination');
    }

    public function test_disabled_short_links_are_not_resolved(): void
    {
        Redirect::query()->create([
            'slug' => 'pausado',
            'destination' => 'https://example.org/programa',
            'is_active' => false,
        ]);

        $this->get('/r/pausado')->assertNotFound();
    }

    public function test_only_administrator_can_manage_short_links(): void
    {
        $this->get('/admin/redirecciones')->assertRedirect('/admin/login');

        $this->actingAs(User::factory()->create())
            ->get('/admin/redirecciones')
            ->assertRedirect('/admin/login');
    }
}
