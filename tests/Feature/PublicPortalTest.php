<?php

namespace Tests\Feature;

use App\Models\ContentItem;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_uses_the_saved_institutional_settings(): void
    {
        $this->seed();
        SiteSetting::current()->update([
            'short_name' => 'CSCM-SD Demo',
            'hero_title' => 'Una portada administrable',
        ]);

        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('CSCM-SD Demo')
            ->assertSee('Una portada administrable')
            ->assertSee('Contenido de demostración')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_unverified_contact_details_are_not_displayed_publicly(): void
    {
        $this->seed();
        SiteSetting::current()->update([
            'phone' => '095 956 7208',
            'whatsapp' => '095 956 7208',
            'contact_is_verified' => false,
        ]);

        $this->get('/contacto')
            ->assertOk()
            ->assertDontSee('095 956 7208')
            ->assertSee('Canales de contacto en validación');
    }

    public function test_public_listings_only_show_published_content(): void
    {
        ContentItem::query()->create([
            'type' => 'news',
            'title' => 'Noticia privada de prueba',
            'slug' => 'noticia-privada-de-prueba',
            'body' => 'Borrador interno',
            'status' => 'draft',
        ]);
        ContentItem::query()->create([
            'type' => 'news',
            'title' => 'Aviso publicado de prueba',
            'slug' => 'aviso-publicado-de-prueba',
            'body' => 'Información pública',
            'status' => 'published',
            'published_at' => now(),
        ]);

        $this->get('/noticias')
            ->assertOk()
            ->assertSee('Aviso publicado de prueba')
            ->assertDontSee('Noticia privada de prueba');
    }

    public function test_public_alarms_catalog_only_shows_the_community_alarms_offering(): void
    {
        ContentItem::query()->create([
            'type' => 'services',
            'title' => 'Alarmas comunitarias',
            'slug' => 'alarmas-comunitarias',
            'status' => 'published',
            'published_at' => now(),
        ]);
        ContentItem::query()->create([
            'type' => 'services',
            'title' => 'Apoyo vecinal',
            'slug' => 'apoyo-vecinal',
            'status' => 'published',
            'published_at' => now(),
        ]);

        $this->get('/servicios')
            ->assertOk()
            ->assertSee('Alarmas comunitarias')
            ->assertDontSee('Apoyo vecinal');

        $this->get('/servicios/apoyo-vecinal')->assertNotFound();
    }

    public function test_article_detail_escapes_content_and_marks_demo_items(): void
    {
        ContentItem::query()->create([
            'type' => 'campaigns',
            'title' => 'Campaña segura',
            'slug' => 'campana-segura',
            'body' => '<script>alert(1)</script>Contenido de prueba',
            'status' => 'published',
            'published_at' => now(),
            'is_demo' => true,
        ]);

        $this->get('/campanas/campana-segura')
            ->assertOk()
            ->assertSee('Contenido de demostración')
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;', false);
    }

    public function test_sitemap_is_served_as_xml(): void
    {
        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('<urlset', false);
    }

    public function test_sitemap_uses_each_content_detail_route_without_duplicate_listing_urls(): void
    {
        ContentItem::query()->create([
            'type' => 'services',
            'title' => 'Alarmas comunitarias',
            'slug' => 'alarmas-comunitarias',
            'status' => 'published',
            'published_at' => now(),
        ]);
        ContentItem::query()->create([
            'type' => 'documents',
            'title' => 'Informe público',
            'slug' => 'informe-publico',
            'status' => 'published',
            'published_at' => now(),
        ]);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee('/alarmas-comunitarias')
            ->assertDontSee('/servicios/alarmas-comunitarias')
            ->assertDontSee('/transparencia</loc>');
    }

    public function test_public_faqs_include_safe_structured_data(): void
    {
        ContentItem::query()->create([
            'type' => 'faqs',
            'title' => '¿Cómo participo?',
            'slug' => 'como-participo',
            'body' => '</script><script>alert(1)</script>',
            'status' => 'published',
            'published_at' => now(),
        ]);

        $this->get('/preguntas-frecuentes')
            ->assertOk()
            ->assertSee('"@type":"FAQPage"', false)
            ->assertSee('\\u003C/script\\u003E', false)
            ->assertDontSee('</script><script>alert(1)</script>', false);
    }

    public function test_public_faqs_are_interactive_and_searchable(): void
    {
        ContentItem::query()->create([
            'type' => 'faqs',
            'title' => '¿Cómo solicitar una capacitación?',
            'slug' => 'solicitar-capacitacion',
            'body' => 'Consulta las convocatorias publicadas.',
            'status' => 'published',
            'published_at' => now(),
        ]);

        $this->get('/preguntas-frecuentes')
            ->assertOk()
            ->assertSee('data-faq-search', false)
            ->assertSee('data-faq-item', false)
            ->assertSee('<details', false)
            ->assertSee('aria-live="polite"', false)
            ->assertSee('Consulta las convocatorias publicadas.');
    }
}
