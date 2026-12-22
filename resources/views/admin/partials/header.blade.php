<header class="adm-header">
    <button class="adm-icon-btn adm-header-burger" type="button" data-bs-toggle="offcanvas" data-bs-target="#admMobileNav" aria-controls="admMobileNav" aria-label="Abrir menú de navegación">
        <i class="bi bi-list" aria-hidden="true"></i>
    </button>

    <a class="adm-brand" href="{{ route('dashboard') }}">
        <img class="adm-brand-logo" src="{{ $siteSettings->logo_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($siteSettings->logo_path) : asset('images/logo-cscm.svg') }}" alt="" width="28" height="28">
        <span class="adm-brand-name">{{ $siteSettings->short_name }}</span>
        <span class="adm-brand-divider" aria-hidden="true"></span>
        <span class="adm-brand-sub">Administración</span>
    </a>

    <button class="adm-header-search" type="button" data-bs-toggle="modal" data-bs-target="#admCommandPalette" aria-label="Buscar sección o acción (Ctrl + K)">
        <i class="bi bi-search" aria-hidden="true"></i>
        <span>Ir a… noticias, capacitaciones, QR</span>
        <kbd aria-hidden="true">Ctrl K</kbd>
    </button>

    <div class="adm-header-actions">
        <a class="adm-header-link" href="{{ route('home') }}" target="_blank" rel="noopener noreferrer">
            <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>
            <span class="adm-header-link-text">Ver portal</span>
            <span class="visually-hidden">(se abre en una pestaña nueva)</span>
        </a>
        @include('admin.partials.user-menu')
    </div>
</header>
