<?php

namespace Tests\Feature\Admin;

use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteSettingsAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_an_administrator_can_open_institutional_settings(): void
    {
        $this->get('/admin/configuracion')->assertRedirect('/admin/login');

        $this->actingAs(User::factory()->create())
            ->get('/admin/configuracion')
            ->assertRedirect('/admin/login');
    }

    public function test_administrator_can_update_institutional_settings(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->put('/admin/configuracion', $this->validSettings())
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'Configuración institucional guardada.');

        $this->assertDatabaseHas('site_settings', [
            'id' => 1,
            'institution_name' => 'Consejo Municipal de Seguridad',
            'phone' => '02 123 4567',
            'contact_is_verified' => 1,
            'updated_by' => $admin->id,
        ]);
    }

    public function test_location_map_only_accepts_google_maps_embeds(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->put('/admin/configuracion', $this->validSettings([
                'map_embed' => '<iframe src="https://example.org/mapa"></iframe>',
            ]))
            ->assertSessionHasErrors('map_embed');
    }

    public function test_homepage_cta_cannot_use_protocol_relative_or_admin_destinations(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->put('/admin/configuracion', $this->validSettings([
            'hero_cta_url' => '//malicious.example/path',
        ]))->assertSessionHasErrors('hero_cta_url');

        $this->put('/admin/configuracion', $this->validSettings([
            'hero_cta_url' => '/admin/login',
        ]))->assertSessionHasErrors('hero_cta_url');
    }

    public function test_administrator_can_save_the_validated_theme_palette(): void
    {
        $palette = [
            'primary' => '#2A1C48',
            'secondary' => '#03B1D6',
            'success' => '#07A950',
            'danger' => '#EB2C45',
            'accent' => '#F8923A',
            'background' => '#F9F8FC',
        ];

        $this->actingAs(User::factory()->admin()->create())
            ->put('/admin/configuracion/apariencia', [
                'colors' => $palette,
                'font_family' => 'serif',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('#F9F8FC', SiteSetting::current()->themeColor('background'));
        $this->assertSame('serif', SiteSetting::current()->font_family);
    }

    public function test_theme_rejects_non_hex_colors_and_unapproved_fonts(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->put('/admin/configuracion/apariencia', [
                'colors' => [
                    'primary' => 'red; background:url(javascript:alert(1))',
                    'secondary' => '#03B1D6',
                    'success' => '#07A950',
                    'danger' => '#EB2C45',
                    'accent' => '#F8923A',
                    'background' => '#FFFFFF',
                ],
                'font_family' => 'body{display:none}',
            ])
            ->assertSessionHasErrors(['colors.primary', 'font_family']);
    }

    public function test_administrator_can_reorder_and_hide_homepage_sections(): void
    {
        $this->seed();
        $admin = User::query()->where('is_owner', true)->sole();
        $section = \App\Models\PageSection::query()->where('code', 'news')->firstOrFail();

        $this->actingAs($admin)
            ->put('/admin/configuracion/secciones', [
                'sections' => [
                    $section->id => ['is_visible' => '0', 'position' => '25'],
                ],
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('page_sections', [
            'id' => $section->id,
            'is_visible' => 0,
            'position' => 25,
        ]);
    }

    private function validSettings(array $overrides = []): array
    {
        return array_replace_recursive([
            'institution_name' => 'Consejo Municipal de Seguridad',
            'short_name' => 'CSCM-SD',
            'tagline' => 'Seguridad para la comunidad',
            'phone' => '02 123 4567',
            'whatsapp' => '099 123 4567',
            'email' => 'contacto@example.gob.ec',
            'address' => 'Santo Domingo, Ecuador',
            'office_hours' => 'Lunes a viernes, 08:00 a 17:00',
            'map_embed' => '<iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12" width="600" height="450"></iframe>',
            'hero_title' => 'Una ciudad más segura',
            'hero_description' => 'Prevención y participación ciudadana.',
            'hero_cta_label' => 'Conoce el programa',
            'hero_cta_url' => '/alarmas-comunitarias',
            'logo_alt' => 'CSCM-SD',
            'social_links' => [
                'facebook' => 'https://facebook.com/example',
                'instagram' => null,
                'youtube' => null,
                'tiktok' => null,
            ],
            'contact_is_verified' => '1',
        ], $overrides);
    }
}
