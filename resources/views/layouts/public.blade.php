@php($settings = $settings ?? \App\Models\SiteSetting::current())
<!doctype html>
<html lang="es" style="--institutional-primary: {{ $settings->themeColor('primary') }}; --institutional-secondary: {{ $settings->themeColor('secondary') }}; --institutional-success: {{ $settings->themeColor('success') }}; --institutional-danger: {{ $settings->themeColor('danger') }}; --institutional-accent: {{ $settings->themeColor('accent') }}; --institutional-background: {{ $settings->themeColor('background') }}; --institutional-font: {{ $settings->cssFontFamily() }};">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="@yield('description', $settings->seo_description ?? $settings->tagline)">
    <meta name="theme-color" content="{{ $settings->themeColor('primary') }}">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:title" content="@yield('title', $settings->seo_title ?? $settings->institution_name)">
    <meta property="og:description" content="@yield('description', $settings->seo_description ?? $settings->tagline)">
    <meta property="og:url" content="{{ request()->url() }}">
    @hasSection('og_image')<meta property="og:image" content="@yield('og_image')">@endif
    <link rel="canonical" href="{{ request()->url() }}">
    @if ($settings->favicon_path)
        <link rel="icon" href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($settings->favicon_path) }}">
    @else
        <link rel="icon" href="{{ asset('favicon.ico') }}">
    @endif
    <title>@yield('title', $settings->seo_title ?? $settings->institution_name)</title>
    <script type="application/ld+json">{!! json_encode([chr(64).'context' => 'https://schema.org', chr(64).'type' => 'GovernmentOrganization', 'name' => $settings->institution_name, 'url' => url('/')], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) !!}</script>
    @yield('schema_json')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <a class="skip-link" href="#contenido">Saltar al contenido</a>
    <nav class="navbar navbar-expand-lg navbar-dark public-navbar">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2" href="{{ route('home') }}" aria-label="{{ $settings->short_name }}, inicio">
                @if ($settings->logo_path)
                    <img class="brand-image" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($settings->logo_path) }}" alt="{{ $settings->logo_alt }}">
                @else
                    <img class="brand-image" src="{{ asset('images/logo-cscm.svg') }}" alt="{{ $settings->logo_alt }}">
                @endif
                <span class="brand-text"><strong>{{ $settings->short_name }}</strong><small>{{ $settings->institution_name }}</small></span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#publicNav" aria-controls="publicNav" aria-expanded="false" aria-label="Abrir menú"><span class="navbar-toggler-icon"></span></button>
            <div class="collapse navbar-collapse" id="publicNav">
                <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1">
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('about.show') ? 'active' : '' }}" href="{{ route('about.show') }}" @if (request()->routeIs('about.show')) aria-current="page" @endif>Nosotros</a></li>
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('services.*', 'community.page') ? 'active' : '' }}" href="{{ route('community.page') }}" @if (request()->routeIs('services.*', 'community.page')) aria-current="page" @endif>Alarmas comunitarias</a></li>
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('training.*') ? 'active' : '' }}" href="{{ route('training.index') }}" @if (request()->routeIs('training.*')) aria-current="page" @endif>Capacitaciones</a></li>
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('news.*') ? 'active' : '' }}" href="{{ route('news.index') }}" @if (request()->routeIs('news.*')) aria-current="page" @endif>Noticias</a></li>
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('campaigns.*') ? 'active' : '' }}" href="{{ route('campaigns.index') }}" @if (request()->routeIs('campaigns.*')) aria-current="page" @endif>Campañas</a></li>
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('contact.show') ? 'active' : '' }}" href="{{ route('contact.show') }}" @if (request()->routeIs('contact.show')) aria-current="page" @endif>Contacto</a></li>
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('support.*') ? 'active' : '' }}" href="{{ route('support.show') }}" @if (request()->routeIs('support.*')) aria-current="page" @endif>Soporte</a></li>
                    <li class="nav-item ms-lg-2"><a class="btn btn-accent btn-sm px-3" href="{{ route('community.page') }}">Conoce el programa</a></li>
                </ul>
            </div>
        </div>
    </nav>
    <main id="contenido">@yield('content')</main>
    <footer class="public-footer py-5">
        <div class="container">
            <div class="row g-4 align-items-start">
                <div class="col-lg-6"><strong class="footer-name">{{ $settings->institution_name }}</strong><p class="text-white-50 mt-2 mb-0">{{ $settings->tagline }}</p></div>
                <div class="col-6 col-lg-3"><h2 class="h6 fw-bold">Información</h2><ul class="footer-links list-unstyled"><li><a href="{{ route('transparency.index') }}">Transparencia</a></li><li><a href="{{ route('faq.index') }}">Preguntas frecuentes</a></li><li><a href="{{ route('contact.show') }}">Contactos</a></li><li><a href="{{ route('support.show') }}">Soporte</a></li></ul></div>
                <div class="col-6 col-lg-3"><h2 class="h6 fw-bold">Contacto</h2>@if ($settings->contact_is_verified && $settings->phone)<a class="footer-contact" href="tel:{{ preg_replace('/[^0-9+]/', '', $settings->phone) }}">{{ $settings->phone }}</a>@else<p class="text-white-50 small">Datos de contacto pendientes de confirmación institucional.</p>@endif
                    @if ($settings->social_links)<div class="d-flex gap-3 mt-3">@foreach ($settings->social_links as $network => $url)@if ($url)<a class="social-link" href="{{ $url }}" target="_blank" rel="noopener noreferrer" aria-label="{{ ucfirst($network) }}"><i class="bi bi-{{ $network }}" aria-hidden="true"></i></a>@endif @endforeach</div>@endif
                </div>
            </div>
            <hr class="border-light opacity-25 my-4">
            <div class="d-flex flex-column flex-md-row justify-content-between gap-2 text-white-50 small"><span>© {{ now()->year }} {{ $settings->short_name }}</span><a class="footer-admin-link" href="{{ route('login') }}">Administración</a></div>
        </div>
    </footer>
    @if ($settings->contact_is_verified && $settings->whatsapp)
        @php($whatsappDigits = preg_replace('/\D/', '', $settings->whatsapp))
        @if (str_starts_with($whatsappDigits, '0')) @php($whatsappDigits = '593'.substr($whatsappDigits, 1)) @endif
        @if ($whatsappDigits)<a class="whatsapp-float" href="https://wa.me/{{ $whatsappDigits }}" target="_blank" rel="noopener noreferrer" aria-label="Escribir por WhatsApp"><i class="bi bi-whatsapp" aria-hidden="true"></i><span>WhatsApp</span></a>@endif
    @endif
</body>
</html>
