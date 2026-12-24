@php($siteSettings = \App\Models\SiteSetting::current())
<!doctype html>
{{-- Las variables --institutional-* son los colores del portal público: solo
     las usan las vistas previas. El panel usa su propia paleta (--adm-*). --}}
<html lang="es" style="--institutional-primary: {{ $siteSettings->themeColor('primary') }}; --institutional-secondary: {{ $siteSettings->themeColor('secondary') }}; --institutional-success: {{ $siteSettings->themeColor('success') }}; --institutional-danger: {{ $siteSettings->themeColor('danger') }}; --institutional-accent: {{ $siteSettings->themeColor('accent') }}; --institutional-background: {{ $siteSettings->themeColor('background') }}; --institutional-font: {{ $siteSettings->cssFontFamily() }};">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Administración') · {{ $siteSettings->short_name }}</title>
    {{-- Aplica el estado del menú lateral antes de pintar para evitar parpadeos. --}}
    {{-- Aplica también si el panel de filtros quedó abierto (arranca cerrado). --}}
    <script>document.documentElement.classList.add('adm-js'); try { if (localStorage.getItem('adm.sidebar') === 'expanded') document.documentElement.classList.add('adm-sidebar-expanded'); if (localStorage.getItem('adm.filters') === 'open') document.documentElement.classList.add('adm-filters-open'); } catch (e) {}</script>
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body class="adm-body" @if ($errors->any()) data-adm-errors='@json($errors->keys())' @endif>
    <a class="adm-skip-link" href="#admin-main">Saltar al contenido</a>

    @include('admin.partials.header')

    <div class="adm-shell">
        @include('admin.partials.sidebar')

        <div class="adm-workspace">
            @include('admin.partials.submenu')

            @if ($__env->hasSection('heading') || $__env->hasSection('toolbar'))
                <div class="adm-toolbar" role="toolbar" aria-label="Herramientas">
                    @yield('heading')
                    @yield('toolbar')
                </div>
            @endif

            {{-- Panel de filtros: franja propia debajo de la barra (x-admin.filter-drawer). --}}
            @yield('filters')

            <main class="adm-main" id="admin-main" tabindex="-1">
                @yield('content')
            </main>
        </div>
    </div>

    {{-- Notificaciones flotantes: visibles también sin JavaScript. --}}
    <div class="adm-toasts" aria-live="polite" aria-atomic="false" data-adm-toasts>
        @if (session('status'))
            <div class="toast adm-toast show" role="status" data-bs-delay="5000">
                <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                <span>{{ session('status') }}</span>
                <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Cerrar aviso"></button>
            </div>
        @endif
    </div>

    @include('admin.partials.command-palette')
    @include('admin.partials.shortcuts-help')
</body>
</html>
