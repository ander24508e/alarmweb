<?php

namespace Tests\Feature\Admin;

use App\Models\ContentItem;
use App\Models\Redirect;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminInterfaceTest extends TestCase
{
    use RefreshDatabase;

    private function news(string $title, string $status = 'published'): ContentItem
    {
        return ContentItem::query()->create([
            'type' => 'news',
            'title' => $title,
            'slug' => str($title)->slug()->value(),
            'status' => $status,
        ]);
    }

    public function test_content_list_can_be_searched_and_filtered_by_status(): void
    {
        $this->news('Simulacro barrial');
        $this->news('Reunión vecinal', 'draft');

        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/contenido/news?q=simulacro')
            ->assertOk()
            ->assertSee('Simulacro barrial')
            ->assertDontSee('Reunión vecinal');

        $this->get('/admin/contenido/news?filter=draft')
            ->assertOk()
            ->assertSee('Reunión vecinal')
            ->assertDontSee('Simulacro barrial');
    }

    public function test_partial_list_request_returns_only_the_list_fragment(): void
    {
        $this->news('Simulacro barrial');

        $response = $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/contenido/news', ['X-Admin-Partial' => 'list'])
            ->assertOk()
            ->assertSee('Simulacro barrial');

        $this->assertStringNotContainsString('<html', $response->getContent());
        $this->assertStringContainsString('data-adm-list', $response->getContent());
    }

    public function test_detail_panel_shows_the_selected_item(): void
    {
        $item = $this->news('Simulacro barrial');

        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/contenido/news/'.$item->id.'/detalle')
            ->assertOk()
            ->assertSee('Simulacro barrial')
            ->assertSee('Editar');

        $this->get('/admin/contenido/campaigns/'.$item->id.'/detalle')->assertNotFound();
    }

    public function test_update_returns_to_the_list_with_its_filters_and_selection(): void
    {
        $item = $this->news('Simulacro barrial');

        $this->actingAs(User::factory()->admin()->create())
            ->put('/admin/contenido/news/'.$item->id, [
                'title' => 'Simulacro barrial actualizado',
                'slug' => 'simulacro-barrial',
                'status' => 'published',
                'back' => 'q=simulacro&filter=published&evil=1',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/admin/contenido/news?sel='.$item->id.'&q=simulacro&filter=published');
    }

    public function test_media_upload_answers_json_for_the_upload_modal(): void
    {
        Storage::fake('public');

        $this->actingAs(User::factory()->admin()->create())
            ->postJson('/admin/multimedia', [
                'file' => UploadedFile::fake()->image('jornada.jpg', 800, 600),
                'title' => 'Jornada barrial',
                'alt_text' => 'Vecinos reunidos en el parque.',
            ])
            ->assertCreated()
            ->assertJsonStructure(['redirect']);

        $this->get('/admin/multimedia?q=jornada')->assertOk()->assertSee('Jornada barrial');
        $this->get('/admin/multimedia?q=inexistente')->assertOk()->assertDontSee('Jornada barrial');
    }

    public function test_short_links_can_be_filtered_by_state(): void
    {
        Redirect::query()->create(['slug' => 'talleres', 'destination' => '/capacitaciones', 'is_active' => true]);
        Redirect::query()->create(['slug' => 'pausado', 'destination' => '/campanas', 'is_active' => false]);

        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/redirecciones?estado=pausados')
            ->assertOk()
            ->assertSee('/r/pausado')
            ->assertDontSee('/r/talleres');
    }

    public function test_guest_password_pages_use_the_institutional_layout(): void
    {
        $this->get('/admin/forgot-password')->assertOk()->assertSee('Recuperar contraseña');
    }
}
