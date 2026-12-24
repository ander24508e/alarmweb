{{-- Menú lateral compacto (escritorio) --}}
<aside class="adm-sidebar" aria-label="Módulos de administración">
    <nav>
        <ul class="adm-sidebar-list">
            @foreach ($adminNav['modules'] as $module)
                @continue(! $module['sidebar'])
                <li>
                    <a class="adm-sidebar-link {{ $module['active'] ? 'active' : '' }}" href="{{ $module['url'] }}" data-label="{{ $module['label'] }}{{ $module['shortcut'] ? ' · G '.strtoupper($module['shortcut']) : '' }}" @if ($module['shortcut']) data-adm-module-key="{{ $module['shortcut'] }}" aria-keyshortcuts="G {{ strtoupper($module['shortcut']) }}" @endif @if ($module['active']) aria-current="page" @endif>
                        <i class="bi {{ $module['icon'] }}" aria-hidden="true"></i>
                        <span class="adm-sidebar-text">{{ $module['label'] }}</span>
                        @if ($module['badge'] > 0)<span class="adm-sidebar-badge" aria-label="{{ $module['badge'] }} {{ $module['badge'] === 1 ? 'nuevo' : 'nuevos' }}">{{ $module['badge'] > 99 ? '99+' : $module['badge'] }}</span>@endif
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>
    <button class="adm-sidebar-link adm-sidebar-toggle" type="button" data-adm-sidebar-toggle data-label="Expandir menú" aria-expanded="false">
        <i class="bi bi-chevron-double-right" aria-hidden="true"></i>
        <span class="adm-sidebar-text">Contraer menú</span>
    </button>
</aside>

{{-- Menú lateral ocultable (móvil y tableta) --}}
<div class="offcanvas offcanvas-start adm-offcanvas" tabindex="-1" id="admMobileNav" aria-labelledby="admMobileNavTitle">
    <div class="offcanvas-header">
        <h2 class="offcanvas-title" id="admMobileNavTitle">{{ $siteSettings->short_name }} · Administración</h2>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Cerrar menú"></button>
    </div>
    <div class="offcanvas-body">
        <nav aria-label="Navegación administrativa">
            @foreach ($adminNav['modules'] as $module)
                @continue(! $module['sidebar'])
                <section class="adm-offcanvas-group {{ $module['active'] ? 'active' : '' }}">
                    <h3><i class="bi {{ $module['icon'] }}" aria-hidden="true"></i> {{ $module['label'] }}@if ($module['badge'] > 0) <span class="adm-sidebar-badge is-inline">{{ $module['badge'] > 99 ? '99+' : $module['badge'] }}</span>@endif</h3>
                    <ul>
                        @foreach ($module['items'] as $item)
                            <li><a class="{{ $item['active'] ? 'active' : '' }}" href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif>{{ $item['label'] }}</a></li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </nav>
    </div>
</div>
