@php
    $href = match ($item->type) {
        'news' => route('news.show', $item->slug),
        'campaigns' => route('campaigns.show', $item->slug),
        'trainings' => route('training.show', $item->slug),
        'services' => route('services.show', $item->slug),
        'pages' => route('pages.show', $item->slug),
        'documents' => $item->document_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($item->document_path) : route('transparency.index'),
        default => null,
    };
@endphp
<article class="content-card h-100">
    @if ($item->image_path)
        <img class="content-card-image" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($item->image_path) }}" alt="{{ $item->image_alt ?? '' }}" loading="lazy">
    @else
        <div class="content-card-placeholder" aria-hidden="true"><i class="bi bi-shield-check"></i></div>
    @endif
    <div class="content-card-body">
        @if ($item->is_demo)<span class="demo-label">Contenido de demostración</span>@endif
        @if ($item->category)<p class="content-card-category">{{ $item->category }}</p>@endif
        <h3 class="h5 fw-bold">@if ($href)<a href="{{ $href }}" @if ($item->type === 'documents' && $item->document_path) target="_blank" rel="noopener noreferrer" @endif>{{ $item->title }}</a>@else{{ $item->title }}@endif</h3>
        @if ($item->excerpt)<p class="text-secondary mb-0">{{ $item->excerpt }}</p>@endif
        @if ($item->starts_at)<p class="small fw-semibold mt-3 mb-0"><i class="bi bi-calendar-event me-1" aria-hidden="true"></i>{{ $item->starts_at->timezone('America/Guayaquil')->format('d/m/Y H:i') }}</p>@endif
    </div>
</article>
