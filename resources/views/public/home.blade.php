@extends('layouts.public')

@section('title', $settings->seo_title ?: $settings->institution_name)
@section('description', $settings->seo_description ?: $settings->tagline)

@section('content')
    @foreach ($sections as $section)
        @switch($section->code)
            @case('hero')
                <section class="public-hero">
                    <div class="container py-5 py-lg-6">
                        <div class="row align-items-center g-4 min-vh-50">
                            <div class="col-lg-7 py-4 py-lg-5">
                                <p class="eyebrow text-white-50">{{ $settings->tagline }}</p>
                                <h1 class="display-3 fw-bold text-white">{{ $settings->hero_title }}</h1>
                                <p class="lead mt-4">{{ $settings->hero_description }}</p>
                                <a class="btn btn-accent btn-lg mt-3" href="{{ $settings->hero_cta_url }}">{{ $settings->hero_cta_label }} <i class="bi bi-arrow-right ms-2" aria-hidden="true"></i></a>
                            </div>
                            <div class="col-lg-5">
                                @if ($banners->isNotEmpty())
                                    <div id="institutionalBanners" class="carousel slide banner-carousel" data-bs-ride="carousel" aria-label="Banners institucionales">
                                        <div class="carousel-inner">
                                            @foreach ($banners as $index => $banner)
                                                <div class="carousel-item {{ $index === 0 ? 'active' : '' }}">
                                                    @if ($banner->image_path)<img class="banner-image" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($banner->image_path) }}" alt="{{ $banner->image_alt ?? '' }}" @if ($index > 0) loading="lazy" @endif>@else<div class="banner-placeholder"><i class="bi bi-megaphone" aria-hidden="true"></i></div>@endif
                                                    <div class="banner-caption"><h2 class="h4 fw-bold">{{ $banner->title }}</h2>@if ($banner->excerpt)<p class="mb-0">{{ $banner->excerpt }}</p>@endif @if ($banner->is_demo)<span class="demo-label demo-label-light mt-2">Demostración</span>@endif</div>
                                                </div>
                                            @endforeach
                                        </div>
                                        @if ($banners->count() > 1)<button class="carousel-control-prev" type="button" data-bs-target="#institutionalBanners" data-bs-slide="prev"><span class="carousel-control-prev-icon" aria-hidden="true"></span><span class="visually-hidden">Anterior</span></button><button class="carousel-control-next" type="button" data-bs-target="#institutionalBanners" data-bs-slide="next"><span class="carousel-control-next-icon" aria-hidden="true"></span><span class="visually-hidden">Siguiente</span></button>@endif
                                    </div>
                                @else
                                    <div class="hero-brand-art"><img src="{{ $settings->logo_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($settings->logo_path) : asset('images/logo-cscm.svg') }}" alt="{{ $settings->logo_alt }}" loading="eager"></div>
                                @endif
                            </div>
                        </div>
                    </div>
                </section>
                @break
            @case('services')
                @if ($services->isNotEmpty())
                    <section class="container py-5 py-lg-6">
                        <div class="section-heading mb-4"><div><p class="eyebrow">{{ $settings->short_name }}</p><h2 class="h1 fw-bold">{{ $section->title }}</h2></div><a class="link-arrow" href="{{ route('community.page') }}">Conoce el programa <i class="bi bi-arrow-right" aria-hidden="true"></i></a></div>
                        <div class="row g-3 g-lg-4">@foreach ($services as $item)<div class="col-md-6 col-lg-4">@include('public.components.content-card', ['item' => $item])</div>@endforeach</div>
                    </section>
                @endif
                @break
            @case('community')
                @php($community = \App\Models\ContentItem::query()->published()->ofType('pages')->where('slug', 'alarmas-comunitarias')->first())
                @php($globalApp = \App\Models\ContentItem::query()->published()->ofType('pages')->where('slug', 'alerta-global')->first())
                <section class="community-band py-5 py-lg-6">
                    <div class="container"><div class="row align-items-center g-4"><div class="col-lg-8"><p class="eyebrow text-white-50">Prevención en tu barrio</p><h2 class="display-5 fw-bold text-white">{{ $community?->excerpt ?: $section->title }}</h2><p class="lead">La seguridad se construye con información, prevención y participación de la comunidad.</p>@if ($community?->is_demo)<span class="demo-label demo-label-light">Contenido de demostración</span>@endif</div><div class="col-lg-4 text-lg-end"><a class="btn btn-light btn-lg" href="{{ route('community.page') }}">Alarmas comunitarias <i class="bi bi-arrow-right ms-2" aria-hidden="true"></i></a></div></div>
                        <div class="community-app-link mt-4"><i class="bi bi-phone me-2" aria-hidden="true"></i><span>{{ $globalApp?->title ?? 'Alerta Global' }}</span><a href="{{ route('app.page') }}">Ver información <i class="bi bi-arrow-right" aria-hidden="true"></i></a></div>
                    </div>
                </section>
                @break
            @case('trainings')
                <section class="container py-5 py-lg-6">
                    <div class="section-heading mb-4"><div><p class="eyebrow">Aprendizaje comunitario</p><h2 class="h1 fw-bold">{{ $section->title }}</h2></div><a class="link-arrow" href="{{ route('training.index') }}">Todas las capacitaciones <i class="bi bi-arrow-right" aria-hidden="true"></i></a></div>
                    @if ($trainings->isNotEmpty())<div class="row g-3">@foreach ($trainings as $item)<div class="col-md-6 col-lg-4">@include('public.components.content-card', ['item' => $item])</div>@endforeach</div>@else<div class="empty-content"><i class="bi bi-calendar2-check" aria-hidden="true"></i><p>Próximamente publicaremos las próximas jornadas.</p></div>@endif
                </section>
                @break
            @case('campaigns')
                @if ($campaigns->isNotEmpty())
                    <section class="campaign-section py-5 py-lg-6"><div class="container"><div class="section-heading mb-4"><div><p class="eyebrow">Prevención y participación</p><h2 class="h1 fw-bold">{{ $section->title }}</h2></div><a class="link-arrow" href="{{ route('campaigns.index') }}">Ver campañas <i class="bi bi-arrow-right" aria-hidden="true"></i></a></div><div class="row g-3">@foreach ($campaigns as $item)<div class="col-md-6 col-lg-4">@include('public.components.content-card', ['item' => $item])</div>@endforeach</div></div></section>
                @endif
                @break
            @case('news')
                <section class="container py-5 py-lg-6"><div class="section-heading mb-4"><div><p class="eyebrow">Mantente informado</p><h2 class="h1 fw-bold">{{ $section->title }}</h2></div><a class="link-arrow" href="{{ route('news.index') }}">Todas las noticias <i class="bi bi-arrow-right" aria-hidden="true"></i></a></div>@if ($news->isNotEmpty())<div class="row g-3">@foreach ($news as $item)<div class="col-md-6 col-lg-4">@include('public.components.content-card', ['item' => $item])</div>@endforeach</div>@else<div class="empty-content"><i class="bi bi-newspaper" aria-hidden="true"></i><p>Las novedades institucionales aparecerán aquí cuando se publiquen.</p></div>@endif</section>
                @break
            @case('gallery')
                @if ($gallery->isNotEmpty())<section class="gallery-band py-5 py-lg-6"><div class="container"><div class="section-heading mb-4"><div><p class="eyebrow">Actividades</p><h2 class="h1 fw-bold">{{ $section->title }}</h2></div><a class="link-arrow" href="{{ route('gallery.index') }}">Ver galería <i class="bi bi-arrow-right" aria-hidden="true"></i></a></div><div class="row g-3">@foreach ($gallery as $item)<div class="col-6 col-lg-4">@include('public.components.content-card', ['item' => $item])</div>@endforeach</div></div></section>@endif
                @break
            @case('transparency')
                <section class="container py-5 py-lg-6"><div class="transparency-callout"><div><p class="eyebrow">Información pública</p><h2 class="h3 fw-bold mb-2">{{ $section->title }}</h2><p class="text-secondary mb-0">Consulta documentos institucionales disponibles para la ciudadanía.</p></div><a class="btn btn-institutional" href="{{ route('transparency.index') }}">Consultar documentos <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i></a></div></section>
                @break
            @case('contact')
                <section class="contact-band py-5"><div class="container d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3"><div><p class="eyebrow text-white-50">Estamos para orientarte</p><h2 class="h2 fw-bold text-white mb-1">{{ $settings->institution_name }}</h2><p class="text-white-50 mb-0">{{ $settings->contact_is_verified && $settings->phone ? 'Contacto: '.$settings->phone : 'Canales de contacto institucional' }}</p></div><a class="btn btn-light btn-lg" href="{{ route('contact.show') }}">Ver contactos <i class="bi bi-arrow-right ms-2" aria-hidden="true"></i></a></div></section>
                @break
        @endswitch
    @endforeach
@endsection
