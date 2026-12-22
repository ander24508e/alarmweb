{{-- Buscador de la barra de herramientas. El atajo "/" enfoca el campo marcado con data-adm-search. --}}
@props(['name' => 'q', 'value' => '', 'placeholder' => 'Buscar…', 'label' => 'Buscar'])
<label {{ $attributes->class('adm-search') }}>
    <span class="visually-hidden">{{ $label }}</span>
    <i class="bi bi-search" aria-hidden="true"></i>
    <input type="search" name="{{ $name }}" value="{{ $value }}" placeholder="{{ $placeholder }}" autocomplete="off" data-adm-search>
    <kbd aria-hidden="true">/</kbd>
</label>
