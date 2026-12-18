<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('content_items')
            ->where('type', 'services')
            ->where('slug', '!=', 'alarmas-comunitarias')
            ->delete();

        $settingDefaults = [
            'hero_title' => [
                'Construimos juntos una ciudad más segura',
                'Alarmas comunitarias para barrios más seguros',
            ],
            'hero_description' => [
                'Conoce nuestros servicios, alarmas comunitarias y programas de capacitación ciudadana.',
                'Conoce cómo la organización vecinal y las alarmas comunitarias fortalecen la prevención en los barrios.',
            ],
            'hero_cta_label' => ['Conoce nuestros servicios', 'Conoce el programa'],
            'hero_cta_url' => ['/servicios', '/alarmas-comunitarias'],
            'seo_description' => [
                'Servicios, prevención y capacitaciones del Consejo de Seguridad Ciudadana Municipal de Santo Domingo.',
                'Alarmas comunitarias y prevención para los barrios de Santo Domingo.',
            ],
        ];

        foreach ($settingDefaults as $column => [$oldDefault, $newDefault]) {
            DB::table('site_settings')
                ->where($column, $oldDefault)
                ->update([$column => $newDefault]);
        }

        DB::table('page_sections')
            ->where('code', 'services')
            ->where('title', 'Servicios institucionales')
            ->update(['title' => 'Alarmas comunitarias']);
    }

    public function down(): void
    {
        // Removed catalog items should not be reintroduced by rolling back this migration.
    }
};
