@php($siteSettings = \App\Models\SiteSetting::current())
<!doctype html>
<html lang="es" style="--institutional-primary: {{ $siteSettings->themeColor('primary') }}; --institutional-secondary: {{ $siteSettings->themeColor('secondary') }}; --institutional-success: {{ $siteSettings->themeColor('success') }}; --institutional-danger: {{ $siteSettings->themeColor('danger') }}; --institutional-accent: {{ $siteSettings->themeColor('accent') }}; --institutional-background: {{ $siteSettings->themeColor('background') }}; --institutional-font: {{ $siteSettings->cssFontFamily() }};">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Acceso administrativo · CSCM-SD</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="admin-login-page">
    <main class="container min-vh-100 d-flex align-items-center justify-content-center py-5">
        <div class="row justify-content-center w-100">
            <div class="col-12 col-sm-10 col-md-7 col-lg-5 col-xl-4">
                <a href="{{ route('home') }}" class="login-back link-light text-decoration-none">← Volver al portal</a>
                <section class="login-card mt-3">
                    <a href="{{ route('home') }}" class="brand-lockup mb-4 text-decoration-none" aria-label="CSCM-SD, ir al inicio">
                        <span class="brand-bars" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></span>
                        <span class="brand-copy"><strong>{{ $siteSettings->short_name }}</strong><small>Consejo de Seguridad<br>Ciudadana Municipal</small></span>
                    </a>
                    <p class="eyebrow mb-2">Área privada</p>
                    <h1 class="h3 fw-bold mb-2">Bienvenido de nuevo</h1>
                    <p class="text-secondary mb-4">Ingresa para administrar el portal institucional.</p>

                    @if (session('status'))
                        <div class="alert alert-success" role="status">{{ session('status') }}</div>
                    @endif
                    @if ($errors->any())
                        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
                    @endif

                    <form method="POST" action="{{ route('login.store') }}" class="vstack gap-3">
                        @csrf
                        <div>
                            <label class="form-label fw-semibold" for="email">Correo institucional</label>
                            <input class="form-control form-control-lg" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
                        </div>
                        <div>
                            <label class="form-label fw-semibold" for="password">Contraseña</label>
                            <input class="form-control form-control-lg" id="password" name="password" type="password" autocomplete="current-password" required>
                        </div>
                        <div class="d-flex align-items-center justify-content-between">
                            <label class="form-check-label d-flex gap-2 align-items-center" for="remember">
                                <input class="form-check-input mt-0" id="remember" type="checkbox" name="remember" value="1">
                                Recordarme
                            </label>
                            <a class="small" href="{{ route('password.request') }}">¿Olvidaste tu contraseña?</a>
                        </div>
                        <button class="btn btn-institutional btn-lg w-100 mt-2" type="submit">Iniciar sesión</button>
                    </form>
                    <p class="small text-secondary mt-4 mb-0">Acceso exclusivo para personal autorizado.</p>
                </section>
                <p class="text-center text-white-50 small mt-4">Consejo de Seguridad Ciudadana Municipal de Santo Domingo</p>
            </div>
        </div>
    </main>
</body>
</html>
