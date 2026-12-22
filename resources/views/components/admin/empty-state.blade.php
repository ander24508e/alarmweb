{{-- Estado sin registros. Uso: <x-admin.empty-state icon="bi-inbox" title="…">Texto<x-slot:actions>…</x-slot:actions></x-admin.empty-state> --}}
@props(['icon' => 'bi-inbox', 'title' => null])
<div {{ $attributes->class('adm-empty') }}>
    <span class="adm-empty-icon" aria-hidden="true"><i class="bi {{ $icon }}"></i></span>
    @if ($title)<p class="adm-empty-title">{{ $title }}</p>@endif
    @if ($slot->isNotEmpty())<p class="adm-empty-text">{{ $slot }}</p>@endif
    @isset($actions)<div class="adm-empty-actions">{{ $actions }}</div>@endisset
</div>
