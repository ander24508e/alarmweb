{{-- Panel de detalle: columna fija en pantallas grandes y panel deslizable (offcanvas) en móviles. --}}
@props(['id', 'title' => 'Detalle'])
<aside {{ $attributes->class('adm-detail offcanvas-xl offcanvas-end') }} id="{{ $id }}" tabindex="-1" aria-labelledby="{{ $id }}-title" data-adm-detail>
    <div class="offcanvas-header d-xl-none">
        <h2 class="offcanvas-title h6 mb-0" id="{{ $id }}-title">{{ $title }}</h2>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#{{ $id }}" aria-label="Cerrar detalle"></button>
    </div>
    <div class="adm-detail-body" data-adm-detail-body aria-live="polite">
        {{ $slot }}
    </div>
</aside>
