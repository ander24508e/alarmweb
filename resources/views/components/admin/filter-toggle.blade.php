{{-- Botón que muestra u oculta el panel de filtros (<x-admin.filter-drawer>).
     Uso: <x-admin.filter-toggle target="admFilters" :active="2" /> --}}
@props(['target', 'active' => 0])
<button type="button" {{ $attributes->class('btn adm-filter-toggle') }} data-adm-filter-toggle aria-controls="{{ $target }}" aria-expanded="false" aria-keyshortcuts="F" title="Mostrar u ocultar filtros (F)">
    <i class="bi bi-funnel" aria-hidden="true"></i>
    <span>Filtros</span>
    <span class="adm-filter-count" data-adm-filter-count @if ($active === 0) hidden @endif>{{ $active }}<span class="visually-hidden"> aplicados</span></span>
    <i class="bi bi-chevron-down adm-filter-chevron" aria-hidden="true"></i>
</button>
