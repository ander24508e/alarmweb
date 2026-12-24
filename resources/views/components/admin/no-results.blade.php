{{-- Búsqueda o filtros sin resultados: un solo texto centrado en el área de
     trabajo. El panel de detalle y la tarjeta del listado se ocultan solos
     (CSS :has en data.css). Uso: <x-admin.no-results>No hay usuarios que coincidan con la búsqueda.</x-admin.no-results> --}}
<div {{ $attributes->class('adm-no-results') }} role="status">
    <p class="adm-no-results-title">Sin resultados</p>
    <p class="adm-no-results-text">{{ $slot }}</p>
</div>
