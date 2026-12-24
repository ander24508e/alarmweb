{{-- Selector compacto para la barra de herramientas. Uso: <x-admin.toolbar-select name="filter" label="Estado" :options="[…]" :selected="…" /> --}}
@props(['name', 'label', 'options' => [], 'selected' => null])
<label {{ $attributes->class('adm-toolbar-field') }}>
    <span class="adm-toolbar-label">{{ $label }}</span>
    <select class="form-select" name="{{ $name }}" data-default="{{ array_key_first($options) }}">
        @foreach ($options as $value => $text)
            <option value="{{ $value }}" @selected((string) $selected === (string) $value)>{{ $text }}</option>
        @endforeach
    </select>
</label>
