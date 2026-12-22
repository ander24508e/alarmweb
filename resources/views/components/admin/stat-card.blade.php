{{-- Indicador compacto. Uso: <x-admin.stat-card label="…" :value="…" icon="bi-…" hint="…" href="…" tone="primary" /> --}}
@props(['label', 'value', 'icon' => null, 'hint' => null, 'href' => null, 'tone' => 'primary'])
@php($tag = $href ? 'a' : 'div')
<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->class(['adm-stat', 'adm-stat-'.$tone, 'is-link' => $href]) }}>
    @if ($icon)<span class="adm-stat-icon" aria-hidden="true"><i class="bi {{ $icon }}"></i></span>@endif
    <span class="adm-stat-body">
        <span class="adm-stat-label">{{ $label }}</span>
        <span class="adm-stat-value">{{ $value }}</span>
        @if ($hint)<span class="adm-stat-hint">{{ $hint }}</span>@endif
    </span>
</{{ $tag }}>
