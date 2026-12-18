<?php

namespace Database\Seeders;

use App\Models\ContentItem;
use Illuminate\Database\Seeder;

class DemoContentSeeder extends Seeder
{
    public function run(): void
    {
        $examples = [
            ['services', 'Alarmas comunitarias', 'alarmas-comunitarias', 'Organización vecinal y tecnología para fortalecer la prevención en los barrios.', 'El portal puede explicar beneficios, funcionamiento y uso responsable de las alarmas. Los procedimientos operativos y contactos deben ser confirmados por el personal institucional antes de publicarse.', true],
            ['campaigns', 'La seguridad llega a tu barrio', 'seguridad-llega-a-tu-barrio', 'Campaña de prevención y participación vecinal.', 'Ejemplo de campaña basado en el texto de referencia. Personalizar y validar antes de su difusión institucional.', true],
            ['campaigns', 'Comercio conectado y seguro', 'comercio-conectado-seguro', 'Recomendaciones para fortalecer la prevención en los comercios.', 'Ejemplo de campaña de demostración. Personalizar y validar antes de su difusión institucional.', false],
            ['pages', 'Nosotros', 'nosotros', 'Conoce al Consejo de Seguridad Ciudadana Municipal de Santo Domingo.', 'El propósito institucional es acercar su labor a la ciudadanía, promocionar las alarmas comunitarias, difundir capacitaciones y compartir información pública. Completar historia, misión, visión y autoridades con información oficial aprobada.', false],
            ['pages', 'Alarmas comunitarias', 'alarmas-comunitarias', 'Tecnología y participación para la prevención comunitaria.', 'Aquí se explicará qué son las alarmas, sus beneficios, recomendaciones y cómo solicitar información. La activación real de alarmas no forma parte de este portal.', false],
            ['pages', 'Alerta Global', 'alerta-global', 'Información y orientación sobre Alerta Global.', 'Los enlaces oficiales, capturas y procedimientos de descarga deben ser proporcionados y validados por el equipo institucional antes de publicarse.', false],
            ['pages', 'Transparencia', 'transparencia', 'Documentos y enlaces oficiales del Consejo.', 'Agregar documentos públicos vigentes y revisar su publicación con el área responsable. No cargar documentos personales o confidenciales.', false],
        ];

        foreach ($examples as [$type, $title, $slug, $excerpt, $body, $featured]) {
            ContentItem::query()->firstOrCreate(
                ['type' => $type, 'slug' => $slug],
                [
                    'title' => $title,
                    'excerpt' => $excerpt,
                    'body' => $body,
                    'status' => 'published',
                    'published_at' => now(),
                    'is_featured' => $featured,
                    'is_demo' => true,
                ],
            );
        }
    }
}
