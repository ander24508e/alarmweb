@php($siteSettings = \App\Models\SiteSetting::current())
<!doctype html>
<html lang="es" style="--institutional-primary: {{ $siteSettings->themeColor('primary') }}; --institutional-secondary: {{ $siteSettings->themeColor('secondary') }}; --institutional-success: {{ $siteSettings->themeColor('success') }}; --institutional-danger: {{ $siteSettings->themeColor('danger') }}; --institutional-accent: {{ $siteSettings->themeColor('accent') }}; --institutional-background: {{ $siteSettings->themeColor('background') }}; --institutional-font: {{ $siteSettings->cssFontFamily() }};">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Administración') · CSCM-SD</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="admin-page">
    <nav class="navbar navbar-expand-lg navbar-dark admin-navbar">
        <div class="container-fluid px-lg-4">
            <a class="navbar-brand fw-bold" href="{{ route('dashboard') }}">{{ $siteSettings->short_name }} <span class="fw-normal opacity-75">/ Administración</span></a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#adminNav" aria-controls="adminNav" aria-expanded="false" aria-label="Abrir navegación"><span class="navbar-toggler-icon"></span></button>
            <div class="collapse navbar-collapse justify-content-end" id="adminNav">
                <div class="d-flex align-items-center gap-3 py-3 py-lg-0">
                    <a class="text-white text-decoration-none small" href="{{ route('home') }}" target="_blank" rel="noopener">Ver portal <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i></a>
                    <span class="text-white-50 small d-none d-md-inline">{{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-outline-light btn-sm">Cerrar sesión</button></form>
                </div>
            </div>
        </div>
    </nav>
    <div class="admin-shell">
        <aside class="admin-sidebar" aria-label="Navegación administrativa">
            <p class="eyebrow mb-3">Administración</p>
            <a class="admin-nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}"><i class="bi bi-grid-1x2" aria-hidden="true"></i> Resumen</a>
            <a class="admin-nav-link" href="{{ Route::has('admin.settings.edit') ? route('admin.settings.edit') : '#' }}"><i class="bi bi-sliders" aria-hidden="true"></i> Configuración</a>
            <a class="admin-nav-link" href="{{ Route::has('admin.settings.appearance') ? route('admin.settings.appearance') : '#' }}"><i class="bi bi-palette" aria-hidden="true"></i> Apariencia</a>
            <span class="admin-nav-caption">Contenido</span>
            <a class="admin-nav-link" href="{{ Route::has('admin.content.index') ? route('admin.content.index', ['type' => 'news']) : '#' }}"><i class="bi bi-newspaper" aria-hidden="true"></i> Noticias</a>
            <a class="admin-nav-link" href="{{ Route::has('admin.content.index') ? route('admin.content.index', ['type' => 'services']) : '#' }}"><i class="bi bi-shield-check" aria-hidden="true"></i> Alarmas comunitarias</a>
            <a class="admin-nav-link" href="{{ Route::has('admin.content.index') ? route('admin.content.index', ['type' => 'trainings']) : '#' }}"><i class="bi bi-calendar-event" aria-hidden="true"></i> Capacitaciones</a>
            <a class="admin-nav-link" href="{{ Route::has('admin.content.index') ? route('admin.content.index', ['type' => 'campaigns']) : '#' }}"><i class="bi bi-megaphone" aria-hidden="true"></i> Campañas</a>
            <a class="admin-nav-link" href="{{ Route::has('admin.content.index') ? route('admin.content.index', ['type' => 'pages']) : '#' }}"><i class="bi bi-file-earmark-text" aria-hidden="true"></i> Páginas</a>
            <a class="admin-nav-link" href="{{ route('admin.content.index', ['type' => 'gallery']) }}"><i class="bi bi-images" aria-hidden="true"></i> Galería</a>
            <a class="admin-nav-link" href="{{ route('admin.content.index', ['type' => 'faqs']) }}"><i class="bi bi-question-circle" aria-hidden="true"></i> Preguntas frecuentes</a>
            <a class="admin-nav-link" href="{{ route('admin.content.index', ['type' => 'documents']) }}"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> Transparencia</a>
            <a class="admin-nav-link" href="{{ route('admin.content.index', ['type' => 'banners']) }}"><i class="bi bi-card-image" aria-hidden="true"></i> Banners</a>
            <a class="admin-nav-link" href="{{ route('admin.redirects.index') }}"><i class="bi bi-link-45deg" aria-hidden="true"></i> Enlaces cortos y QR</a>
            <a class="admin-nav-link" href="{{ Route::has('admin.media.index') ? route('admin.media.index') : '#' }}"><i class="bi bi-images" aria-hidden="true"></i> Multimedia</a>
            <a class="admin-nav-link" href="{{ route('profile.edit') }}"><i class="bi bi-person-lock" aria-hidden="true"></i> Mi cuenta</a>
        </aside>
        <main class="admin-main">
            @if (session('status'))
                <div class="alert alert-success" role="status">{{ session('status') }}</div>
            @endif
            @yield('content')
        </main>
    </div>
</body>
</html>
