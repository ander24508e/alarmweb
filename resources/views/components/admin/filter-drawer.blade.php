{{-- Panel de filtros: franja propia debajo de la barra azul que baja al pulsar
     <x-admin.filter-toggle>. Va en @section('filters'), fuera del formulario: cada
     selector se asocia al formulario con form="admFilterForm".
     Arranca cerrado y recuerda si se dejó abierto (resources/js/admin/filters.js).
     Uso: <x-admin.filter-drawer id="admFilters" :clear-url="…" :active="2">…selectores…</x-admin.filter-drawer> --}}
@props(['id', 'clearUrl', 'active' => 0, 'form' => 'admFilterForm'])
<div {{ $attributes->class('adm-filter-drawer') }} id="{{ $id }}" data-adm-filter-drawer data-form="{{ $form }}" role="group" aria-label="Filtros">
    <div class="adm-filter-drawer-inner">
        <div class="adm-filter-drawer-body">
            {{ $slot }}
            <a class="adm-filter-clear" href="{{ $clearUrl }}" data-adm-filter-clear @if ($active === 0) hidden @endif><i class="bi bi-x-circle" aria-hidden="true"></i> Limpiar filtros</a>
        </div>
    </div>
</div>
