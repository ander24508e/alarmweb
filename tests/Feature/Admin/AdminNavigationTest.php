<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_sidebar_shows_six_modules_to_administrators(): void
    {
        $response = $this->actingAs(User::factory()->admin()->create())->get('/admin/dashboard');

        $response->assertOk();
        $this->assertSame(6, preg_match_all('/<a class="adm-sidebar-link[ "]/', $response->getContent()));
        $response->assertSeeInOrder(['Resumen', 'Alarmas', 'Publicaciones', 'Recursos', 'Configuración', 'Acceso']);
    }

    public function test_readers_do_not_see_the_access_module_or_create_actions(): void
    {
        $response = $this->actingAs(User::factory()->reader()->create())->get('/admin/dashboard');

        $response->assertOk();
        $this->assertSame(5, preg_match_all('/<a class="adm-sidebar-link[ "]/', $response->getContent()));
        $response->assertDontSee(route('admin.users.index'), false);
        $response->assertDontSee(route('admin.content.create', ['type' => 'news']), false);
    }

    public function test_content_type_marks_its_module_and_submenu_item_as_active(): void
    {
        $response = $this->actingAs(User::factory()->admin()->create())->get('/admin/contenido/news');

        $response->assertOk();
        $response->assertSee('aria-label="Secciones de Publicaciones"', false);
        $html = $response->getContent();
        $this->assertMatchesRegularExpression('#class="adm-submenu-link active" href="[^"]*/contenido/news"\s+aria-current="page"#', $html);
        $this->assertSame(1, preg_match_all('#class="adm-submenu-link active"#', $html));
    }

    public function test_every_module_page_has_an_active_submenu(): void
    {
        $admin = User::factory()->admin()->create();

        foreach ([
            '/admin/contenido/services' => 'Alarmas',
            '/admin/contenido/gallery' => 'Recursos',
            '/admin/multimedia' => 'Recursos',
            '/admin/redirecciones' => 'Recursos',
            '/admin/configuracion' => 'Configuración',
            '/admin/configuracion/apariencia' => 'Configuración',
            '/admin/profile' => 'Mi cuenta',
        ] as $path => $module) {
            $this->actingAs($admin)->get($path)
                ->assertOk()
                ->assertSee('aria-label="Secciones de '.$module.'"', false)
                ->assertSee('aria-current="page"', false);
        }
    }
}
