@extends('layouts.public')

@section('title', 'Transparencia · '.$settings->short_name)
@section('description', $page?->seo_description ?: $page?->excerpt ?: 'Documentos públicos del '.$settings->institution_name)

@section('content')
    <header class="public-page-heading"><div class="container py-5"><p class="eyebrow">Información pública</p><h1 class="display-5 fw-bold">{{ $page?->title ?? 'Transparencia' }}</h1><p class="lead mb-0">{{ $page?->excerpt ?? 'Documentos institucionales y enlaces de consulta para la ciudadanía.' }}</p></div></header>
    <section class="container py-5 py-lg-6">
        @if ($page?->is_demo)<div class="alert alert-warning" role="note">El texto introductorio es de demostración y debe revisarse con el área responsable.</div>@endif
        @if ($page?->body)<div class="article-body mb-5">{{ $page->body }}</div>@endif
        <h2 class="h3 fw-bold mb-4">Documentos públicos</h2>
        @if ($items->isNotEmpty())<div class="row g-3">@foreach ($items as $item)<div class="col-md-6 col-lg-4">@include('public.components.content-card', ['item' => $item])</div>@endforeach</div><div class="mt-4">{{ $items->links() }}</div>@else<div class="empty-content"><i class="bi bi-file-earmark-text" aria-hidden="true"></i><p>Los documentos se agregarán después de su revisión y aprobación institucional.</p></div>@endif
    </section>
@endsection
