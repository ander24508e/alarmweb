@extends('layouts.public')

@section('title', ($item->seo_title ?: $item->title).' · '.$settings->short_name)
@section('description', $item->seo_description ?: $item->excerpt ?: $settings->seo_description)
@section('og_type', 'article')
@if ($item->image_path) @section('og_image', \Illuminate\Support\Facades\Storage::disk('public')->url($item->image_path)) @endif

@section('content')
    <header class="public-page-heading"><div class="container py-5"><p class="eyebrow">{{ $settings->short_name }}</p><h1 class="display-5 fw-bold">{{ $item->title }}</h1>@if ($item->excerpt)<p class="lead mb-0">{{ $item->excerpt }}</p>@endif</div></header>
    <article class="container public-article py-5 py-lg-6">
        @if ($item->is_demo)<div class="alert alert-warning" role="note"><i class="bi bi-info-circle me-2" aria-hidden="true"></i>Contenido de demostración: revisar y completar con información institucional aprobada.</div>@endif
        @if ($item->image_path)<img class="article-image mb-4" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($item->image_path) }}" alt="{{ $item->image_alt ?? '' }}">@endif
        <div class="article-body">{{ $item->body }}</div>
        @if ($item->slug === 'alerta-global' && ($item->meta['android_url'] ?? null || $item->meta['ios_url'] ?? null || $item->meta['qr_path'] ?? null))
            <section class="contact-card mt-5" aria-labelledby="alerta-downloads"><h2 class="h4 fw-bold" id="alerta-downloads">Descarga oficial</h2><p class="text-secondary">Usa los enlaces de la tienda oficial o escanea el código QR institucional.</p>
                <div class="d-flex flex-wrap gap-2">@if ($item->meta['android_url'] ?? null)<a class="btn btn-institutional" href="{{ $item->meta['android_url'] }}" target="_blank" rel="noopener noreferrer"><i class="bi bi-google-play me-1" aria-hidden="true"></i> Descargar para Android</a>@endif @if ($item->meta['ios_url'] ?? null)<a class="btn btn-outline-secondary" href="{{ $item->meta['ios_url'] }}" target="_blank" rel="noopener noreferrer"><i class="bi bi-apple me-1" aria-hidden="true"></i> Descargar para iPhone</a>@endif</div>
                @if ($item->meta['qr_path'] ?? null)<img class="mt-4 rounded border p-2" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($item->meta['qr_path']) }}" alt="Código QR oficial de descarga de Alerta Global" width="180" height="180" loading="lazy">@endif
            </section>
        @endif
        @if ($item->external_url)<a class="btn btn-institutional mt-4" href="{{ $item->external_url }}" target="_blank" rel="noopener noreferrer">Más información <i class="bi bi-box-arrow-up-right ms-1" aria-hidden="true"></i></a>@endif
    </article>
@endsection
