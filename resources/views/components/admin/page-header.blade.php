{{-- Encabezado de página: <x-admin.page-header eyebrow="…" title="…" description="…"><x-slot:actions>…</x-slot:actions></x-admin.page-header> --}}
@props(['eyebrow' => null, 'title', 'description' => null, 'count' => null])
<div {{ $attributes->class('adm-page-header') }}>
    <div class="adm-page-header-text">
        @if ($eyebrow)<p class="eyebrow">{{ $eyebrow }}</p>@endif
        <h1 class="h2 mb-0">{{ $title }} @if (! is_null($count))<span class="adm-count">{{ $count }}</span>@endif</h1>
        @if ($description)<p class="text-secondary mb-0">{{ $description }}</p>@endif
    </div>
    @isset($actions)<div class="adm-page-header-actions">{{ $actions }}</div>@endisset
</div>
