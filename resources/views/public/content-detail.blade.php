@extends('layouts.public')

@section('title', ($item->seo_title ?: $item->title).' · '.$settings->short_name)
@section('description', $item->seo_description ?: $item->excerpt ?: $settings->seo_description)
@section('og_type', 'article')
@if ($item->image_path) @section('og_image', \Illuminate\Support\Facades\Storage::disk('public')->url($item->image_path)) @endif

@section('content')
    @php($backRoute = match ($contentType) { \App\Enums\ContentType::Services => route('services.index'), \App\Enums\ContentType::News => route('news.index'), \App\Enums\ContentType::Campaigns => route('campaigns.index'), default => route('training.index') })
    <article>
        <header class="public-page-heading"><div class="container py-5"><a class="article-back" href="{{ $backRoute }}"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i> {{ $contentType->label() }}</a><p class="eyebrow mt-4">{{ $item->category ?: $contentType->singularLabel() }}</p><h1 class="display-5 fw-bold">{{ $item->title }}</h1>@if ($item->excerpt)<p class="lead mb-0">{{ $item->excerpt }}</p>@endif</div></header>
        <div class="container public-article py-5 py-lg-6">
            @if ($item->is_demo)<div class="alert alert-warning" role="note">Contenido de demostración: revisar y aprobar antes de su difusión institucional.</div>@endif
            @if ($item->image_path)<img class="article-image mb-4" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($item->image_path) }}" alt="{{ $item->image_alt ?? '' }}">@endif
            <div class="article-meta mb-4">
                @if ($item->published_at)<span><i class="bi bi-calendar3 me-1" aria-hidden="true"></i><time datetime="{{ $item->published_at->toIso8601String() }}">{{ $item->published_at->timezone('America/Guayaquil')->translatedFormat('d F Y') }}</time></span>@endif
                @if ($item->starts_at)<span><i class="bi bi-clock me-1" aria-hidden="true"></i>{{ $item->starts_at->timezone('America/Guayaquil')->format('d/m/Y H:i') }}</span>@endif
            </div>
            <div class="article-body">{{ $item->body }}</div>
            @if ($contentType === \App\Enums\ContentType::Trainings)
                <dl class="training-details mt-4">
                    @if ($item->location)<div><dt>Lugar</dt><dd>{{ $item->location }}</dd></div>@endif
                    @if ($item->address)<div><dt>Dirección</dt><dd>{{ $item->address }}</dd></div>@endif
                    @if ($item->audience)<div><dt>Público objetivo</dt><dd>{{ $item->audience }}</dd></div>@endif
                    @if ($item->capacity)<div><dt>Cupos</dt><dd>{{ $item->capacity }}</dd></div>@endif
                </dl>
                @if ($item->registration_url)<a class="btn btn-institutional btn-lg mt-3" href="{{ $item->registration_url }}" target="_blank" rel="noopener noreferrer">Prerregistro <i class="bi bi-box-arrow-up-right ms-1" aria-hidden="true"></i></a>@endif
                @if ($item->whatsapp_url)<a class="btn btn-outline-success btn-lg mt-3 ms-2" href="{{ $item->whatsapp_url }}" target="_blank" rel="noopener noreferrer">Consultar por WhatsApp</a>@endif
            @endif
            @if ($item->external_url)<a class="btn btn-outline-secondary mt-4" href="{{ $item->external_url }}" target="_blank" rel="noopener noreferrer">Más información <i class="bi bi-box-arrow-up-right ms-1" aria-hidden="true"></i></a>@endif
        </div>
    </article>
@endsection
