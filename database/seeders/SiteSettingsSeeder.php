<?php

namespace Database\Seeders;

use App\Models\PageSection;
use App\Models\SiteSetting;
use Illuminate\Database\Seeder;

class SiteSettingsSeeder extends Seeder
{
    public function run(): void
    {
        SiteSetting::query()->firstOrCreate(['id' => 1], [
            'institution_name' => 'Consejo de Seguridad Ciudadana Municipal de Santo Domingo',
            'short_name' => 'CSCM-SD',
            'tagline' => 'Seguridad al servicio de la comunidad',
            'phone' => '095 956 7208',
            'logo_alt' => 'CSCM-SD, Consejo de Seguridad Ciudadana Municipal',
            'hero_title' => 'Alarmas comunitarias para barrios más seguros',
            'hero_description' => 'Conoce cómo la organización vecinal y las alarmas comunitarias fortalecen la prevención en los barrios.',
            'hero_cta_label' => 'Conoce el programa',
            'hero_cta_url' => '/alarmas-comunitarias',
            'font_family' => 'system',
            'colors' => SiteSetting::defaultColors(),
            'social_links' => [],
            'contact_is_verified' => false,
            'seo_title' => 'CSCM-SD · Seguridad al servicio de la comunidad',
            'seo_description' => 'Alarmas comunitarias y prevención para los barrios de Santo Domingo.',
        ]);

        $sections = [
            ['code' => 'hero', 'title' => 'Portada'],
            ['code' => 'services', 'title' => 'Alarmas comunitarias'],
            ['code' => 'community', 'title' => 'Alarmas comunitarias y Alerta Global'],
            ['code' => 'trainings', 'title' => 'Próximas capacitaciones'],
            ['code' => 'campaigns', 'title' => 'Campañas ciudadanas'],
            ['code' => 'news', 'title' => 'Últimas noticias'],
            ['code' => 'gallery', 'title' => 'Galería institucional'],
            ['code' => 'transparency', 'title' => 'Transparencia'],
            ['code' => 'contact', 'title' => 'Contactos'],
        ];

        foreach ($sections as $position => $section) {
            PageSection::query()->firstOrCreate(['code' => $section['code']], [
                'title' => $section['title'],
                'is_visible' => true,
                'position' => $position,
            ]);
        }
    }
}
