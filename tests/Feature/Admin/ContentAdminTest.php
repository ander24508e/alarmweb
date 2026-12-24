<?php

namespace Tests\Feature\Admin;

use App\Models\ContentItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContentAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_the_administrator_can_open_the_content_manager(): void
    {
        $this->get('/admin/contenido/news')->assertRedirect('/admin/login');

        $this->actingAs(User::factory()->create())
            ->get('/admin/contenido/news')
            ->assertRedirect('/admin/login');
    }

    public function test_administrator_can_publish_content_and_it_appears_on_the_public_site(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post('/admin/contenido/news', [
                'title' => 'Jornada de prevención',
                'slug' => 'jornada-prevencion',
                'excerpt' => 'Información para la ciudadanía.',
                'body' => 'Contenido validado.',
                'status' => 'published',
                'is_featured' => '1',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/admin/contenido/news');

        $this->assertDatabaseHas('content_items', [
            'type' => 'news',
            'slug' => 'jornada-prevencion',
            'status' => 'published',
            'is_featured' => 1,
        ]);

        $this->get('/noticias')->assertOk()->assertSee('Jornada de prevención');
        $this->get('/noticias/jornada-prevencion')->assertOk()->assertSee('Contenido validado.');
    }

    public function test_drafts_remain_private_and_external_links_require_https(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/admin/contenido/campaigns', [
            'title' => 'Campaña en preparación',
            'slug' => 'campana-en-preparacion',
            'body' => 'Borrador interno.',
            'status' => 'draft',
        ])->assertSessionHasNoErrors();

        $this->get('/campanas')->assertOk()->assertDontSee('Campaña en preparación');

        $this->actingAs($admin)->post('/admin/contenido/campaigns', [
            'title' => 'Enlace inseguro',
            'slug' => 'enlace-inseguro',
            'status' => 'published',
            'external_url' => 'http://example.org',
        ])->assertSessionHasErrors('external_url');
    }

    public function test_admin_can_soft_delete_and_restore_content(): void
    {
        $admin = User::factory()->admin()->create();
        $item = ContentItem::query()->create([
            'type' => 'services',
            'title' => 'Alarmas comunitarias',
            'slug' => 'alarmas-comunitarias',
            'status' => 'published',
        ]);

        $this->actingAs($admin)->delete('/admin/contenido/services/'.$item->id)
            ->assertRedirect();
        $this->assertSoftDeleted('content_items', ['id' => $item->id]);
        $this->get('/servicios')->assertDontSee('content-card-body', false);

        $this->put('/admin/contenido/services/'.$item->id.'/restaurar')->assertRedirect();
        $this->assertDatabaseHas('content_items', ['id' => $item->id, 'deleted_at' => null]);
        $this->get('/servicios')->assertSee('content-card-body', false)->assertSee('Alarmas comunitarias');
    }

    public function test_administrator_cannot_publish_another_offering_in_the_alarms_catalog(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post('/admin/contenido/services', [
                'title' => 'Apoyo vecinal',
                'slug' => 'apoyo-vecinal',
                'status' => 'published',
            ])
            ->assertSessionHasErrors(['title', 'slug']);

        $this->assertDatabaseMissing('content_items', ['type' => 'services', 'slug' => 'apoyo-vecinal']);
    }

    public function test_invalid_content_types_are_not_available_in_the_manager(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/contenido/accounts')
            ->assertNotFound();
    }

    public function test_alerta_global_page_can_publish_official_store_links(): void
    {
        $this->actingAs(User::factory()->admin()->create())->post('/admin/contenido/pages', [
            'title' => 'Alerta Global',
            'slug' => 'alerta-global',
            'body' => 'Aplicación oficial.',
            'status' => 'published',
            'android_url' => 'https://play.google.com/store/apps/details?id=example',
            'ios_url' => 'https://apps.apple.com/app/example',
        ])->assertSessionHasNoErrors();

        $this->get('/alerta-global')
            ->assertOk()
            ->assertSee('Descargar para Android')
            ->assertSee('https://play.google.com/store/apps/details?id=example')
            ->assertSee('Descargar para iPhone')
            ->assertSee('https://apps.apple.com/app/example');
    }

    public function test_administrator_can_open_content_and_redirect_management_screens(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->get('/admin/dashboard')->assertOk()->assertSee('Contenido publicado');
        $this->get('/admin/contenido/trainings')->assertOk()->assertSee('Capacitaciones');
        $this->get('/admin/contenido/trainings/crear')->assertOk()->assertSee('Crear capacitación');
        $this->get('/admin/redirecciones')->assertOk()->assertSee('Enlaces cortos y QR');
    }
}
