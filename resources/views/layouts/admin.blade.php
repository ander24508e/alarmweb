@php($siteSettings = \App\Models\SiteSetting::current())
<!doctype html>
{{-- Las variables --institutional-* son los colores del portal público: solo
     las usan las vistas previas. El panel usa su propia paleta (--adm-*). --}}
<html lang="es" style="--institutional-primary: {{ $siteSettings->themeColor('primary') }}; --institutional-secondary: {{ $siteSettings->themeColor('secondary') }}; --institutional-success: {{ $siteSettings->themeColor('success') }}; --institutional-danger: {{ $siteSettings->themeColor('danger') }}; --institutional-accent: {{ $siteSettings->themeColor('accent') }}; --institutional-background: {{ $siteSettings->themeColor('background') }}; --institutional-font: {{ $siteSettings->cssFontFamily() }};">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Administración') · {{ $siteSettings->short_name }}</title>
    {{-- Aplica el estado del menú lateral antes de pintar para evitar parpadeos. --}}
    <script>try { if (localStorage.getItem('adm.sidebar') === 'expanded') document.documentElement.classList.add('adm-sidebar-expanded'); } catch (e) {}</script>
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body class="adm-body">
    <a class="adm-skip-link" href="#admin-main">Saltar al contenido</a>

    @include('admin.partials.header')

    <div class="adm-shell">
        @include('admin.partials.sidebar')

        <div class="adm-workspace">
            @include('admin.partials.submenu')

            @hasSection('toolbar')
                <div class="adm-toolbar" role="toolbar" aria-label="Herramientas">
                    @yield('toolbar')
                </div>
            @endif

            <main class="adm-main" id="admin-main" tabindex="-1">
                @if (session('status'))
                    <div class="alert alert-success adm-alert" role="status"><i class="bi bi-check-circle-fill" aria-hidden="true"></i> {{ session('status') }}</div>
                @endif
                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
