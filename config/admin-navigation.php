<?php

/*
|--------------------------------------------------------------------------
| Navegación del panel administrativo
|--------------------------------------------------------------------------
|
| Única fuente de la navegación: el menú lateral muestra los módulos y el
| submenú horizontal muestra los elementos del módulo activo.
|
| Cada elemento:
|   - route:  nombre de la ruta de destino.
|   - params: parámetros de la ruta; también deben coincidir para marcarlo
|             como activo (por ejemplo, el tipo de contenido).
|   - active: patrones de rutas (routeIs) que lo marcan como activo.
|
| 'sidebar' => false oculta el módulo del menú lateral (Mi cuenta vive en
| el menú del usuario, en el encabezado).
|
*/

$content = fn (string $label, string $type, string $icon): array => [
    'label' => $label,
    'icon' => $icon,
    'route' => 'admin.content.index',
    'params' => ['type' => $type],
    'active' => ['admin.content.*'],
];

return [

    'modules' => [

        'resumen' => [
            'label' => 'Resumen',
            'icon' => 'bi-grid-1x2',
            'key' => 'r',
            'items' => [
                ['label' => 'Panel general', 'icon' => 'bi-speedometer2', 'route' => 'dashboard', 'active' => ['dashboard']],
            ],
        ],

        'alarmas' => [
            'label' => 'Alarmas',
            'icon' => 'bi-shield-check',
            'key' => 'a',
            'items' => [
                $content('Alarmas comunitarias', 'services', 'bi-broadcast'),
                $content('Capacitaciones', 'trainings', 'bi-calendar-event'),
                $content('Preguntas frecuentes', 'faqs', 'bi-question-circle'),
            ],
        ],

        'publicaciones' => [
            'label' => 'Publicaciones',
            'icon' => 'bi-newspaper',
            'key' => 'p',
            'items' => [
                $content('Noticias', 'news', 'bi-newspaper'),
                $content('Campañas', 'campaigns', 'bi-megaphone'),
                $content('Páginas', 'pages', 'bi-file-earmark-text'),
                $content('Transparencia', 'documents', 'bi-file-earmark-pdf'),
            ],
        ],

        'recursos' => [
            'label' => 'Recursos',
            'icon' => 'bi-collection',
            'key' => 'm',
            'items' => [
                $content('Galería', 'gallery', 'bi-images'),
                ['label' => 'Multimedia', 'icon' => 'bi-folder2-open', 'route' => 'admin.media.index', 'active' => ['admin.media.*']],
                $content('Banners', 'banners', 'bi-card-image'),
                ['label' => 'Enlaces y QR', 'icon' => 'bi-qr-code', 'route' => 'admin.redirects.index', 'active' => ['admin.redirects.*']],
            ],
        ],

        'configuracion' => [
            'label' => 'Configuración',
            'icon' => 'bi-gear',
            'key' => 'c',
            'items' => [
                ['label' => 'Información general', 'icon' => 'bi-building', 'route' => 'admin.settings.edit', 'active' => ['admin.settings.edit']],
                ['label' => 'Apariencia', 'icon' => 'bi-palette', 'route' => 'admin.settings.appearance', 'active' => ['admin.settings.appearance']],
            ],
        ],

        'cuenta' => [
            'label' => 'Mi cuenta',
            'icon' => 'bi-person-circle',
            'sidebar' => false,
            'items' => [
                ['label' => 'Seguridad de la cuenta', 'icon' => 'bi-person-lock', 'route' => 'profile.edit', 'active' => ['profile.edit']],
            ],
        ],

    ],

];
