@extends('layouts.public')

@section('title', 'Galería · '.$settings->short_name)

@section('content')
    <header class="public-page-heading"><div class="container py-5"><p class="eyebrow">Fotografías institucionales autorizadas</p><h1 class="display-5 fw-bold">Galería</h1><p class="lead mb-0">Actividades y programas del Consejo.</p></div></header>
    <section class="container py-5 py-lg-6">
        @if ($items->isNotEmpty())<div class="row g-3">@foreach ($items as $item)<div class="col-6 col-lg-4">@include('public.components.content-card', ['item' => $item])</div>@endforeach</div><div class="mt-4">{{ $items->links() }}</div>@else<div class="empty-content"><i class="bi bi-images" aria-hidden="true"></i><p>La galería se actualizará con fotografías aprobadas por la institución.</p></div>@endif
    </section>
@endsection
