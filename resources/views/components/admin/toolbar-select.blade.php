{{-- Selector compacto de filtros. Uso: <x-admin.toolbar-select name="filter" label="Estado" :options="[…]" :selected="…" form="admFilterForm" />
     «form» lo asocia al formulario de la barra cuando está fuera de él (panel de filtros). --}}
@props(['name', 'label', 'options' => [], 'selected' => null, 'form' => null])
<label {{ $attributes->class('adm-toolbar-field') }}>
    <span class="adm-toolbar-label">{{ $label }}</span>
    <select class="form-select" name="{{ $name }}" @if ($form) form="{{ $form }}" @endif data-default="{{ array_key_first($options) }}">
        @foreach ($options as $value => $text)
            <option value="{{ $value }}" @selected((string) $selected === (string) $value)>{{ $text }}</option>
        @endforeach
    </select>
</label>
