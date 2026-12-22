@php($siteSettings = \App\Models\SiteSetting::current())
<!doctype html>
<html lang="es" style="--institutional-primary: {{ $siteSettings->themeColor('primary') }}; --institutional-secondary: {{ $siteSettings->themeColor('secondary') }}; --institutional-success: {{ $siteSettings->themeColor('success') }}; --institutional-danger: {{ $siteSettings->themeColor('danger') }}; --institutional-accent: {{ $siteSettings->themeColor('accent') }}; --institutional-background: {{ $siteSettings->themeColor('background') }}; --institutional-font: {{ $siteSettings->cssFontFamily() }};">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title ?? 'Acceso administrativo' }} · CSCM-SD</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="admin-login-page">
    <main class="container min-vh-100 d-flex align-items-center justify-content-center py-5">
        <div class="row justify-content-center w-100">
            <div class="col-12 col-sm-10 col-md-7 col-lg-5 col-xl-4">
                <a href="{{ route('login') }}" class="login-back link-light text-decoration-none">← Volver al acceso</a>
                <section class="login-card mt-3">
                    <a href="{{ route('home') }}" class="brand-lockup mb-4 text-decoration-none" aria-label="CSCM-SD, ir al inicio">
                        <span class="brand-bars" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></span>
                        <span class="brand-copy"><strong>{{ $siteSettings->short_name }}</strong><small>Consejo de Seguridad<br>Ciudadana Municipal</small></span>
                    </a>
                    <p class="eyebrow mb-2">Área privada</p>
                    <h1 class="h3 fw-bold mb-2">{{ $title ?? 'Acceso administrativo' }}</h1>
                    @isset($description)<p class="text-secondary mb-4">{{ $description }}</p>@endisset

                    @if (session('status') && session('status') !== 'verification-link-sent')
                        <div class="alert alert-success" role="status">{{ session('status') }}</div>
                    @endif
                    @if ($errors->any())
                        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
                    @endif

                    {{ $slot }}
                </section>
                <p class="text-center text-white-50 small mt-4">Consejo de Seguridad Ciudadana Municipal de Santo Domingo</p>
            </div>
        </div>
    </main>
</body>
</html>
