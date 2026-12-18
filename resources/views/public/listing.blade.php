@extends('layouts.public')

@section('title', $contentType->label().' · '.$settings->short_name)
@section('description', $settings->seo_description ?: $settings->tagline)

@section('content')
    <header class="public-page-heading"><div class="container py-5"><p class="eyebrow">{{ $settings->short_name }}</p><h1 class="display-5 fw-bold">{{ $contentType->label() }}</h1><p class="lead mb-0">Información del Consejo de Seguridad Ciudadana Municipal de Santo Domingo.</p></div></header>
    <section class="container py-5 py-lg-6">
        @if ($items->isNotEmpty())
            <div class="row g-3 g-lg-4">@foreach ($items as $item)<div class="col-md-6 col-lg-4">@include('public.components.content-card', ['item' => $item])</div>@endforeach</div>
            <div class="mt-4">{{ $items->links() }}</div>
        @else
            <div class="empty-content"><i class="bi bi-inbox" aria-hidden="true"></i><p>El contenido de esta sección se publicará cuando esté confirmado.</p></div>
        @endif
    </section>
@endsection
