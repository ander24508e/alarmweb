@extends('layouts.admin')

@section('title', 'Panel administrativo')

@section('content')
    <p class="eyebrow mb-2">Panel administrativo</p>
    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-3 mb-4">
        <div><h1 class="h2 fw-bold mb-1">Hola, {{ auth()->user()->name }}</h1><p class="text-secondary mb-0">Administra el contenido público del Consejo de Seguridad Ciudadana Municipal.</p></div>
        <a class="btn btn-outline-secondary" href="{{ route('home') }}" target="_blank" rel="noopener noreferrer">Ver portal público <i class="bi bi-box-arrow-up-right ms-1" aria-hidden="true"></i></a>
    </div>
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3"><div class="admin-card h-100"><p class="eyebrow">Contenido publicado</p><p class="display-6 fw-bold mb-0">{{ $publishedCount }}</p></div></div>
        <div class="col-sm-6 col-xl-3"><div class="admin-card h-100"><p class="eyebrow">Borradores</p><p class="display-6 fw-bold mb-0">{{ $draftCount }}</p></div></div>
        <div class="col-sm-6 col-xl-3"><a class="admin-card h-100 text-decoration-none d-block" href="{{ route('admin.settings.edit') }}"><p class="eyebrow">Portal institucional</p><p class="h5 fw-bold mb-0">{{ $settings->short_name }}</p><span class="small text-secondary">Revisar datos y contacto</span></a></div>
        <div class="col-sm-6 col-xl-3"><a class="admin-card h-100 text-decoration-none d-block" href="{{ route('admin.settings.appearance') }}"><p class="eyebrow">Portada</p><p class="h5 fw-bold mb-0">Secciones y diseño</p><span class="small text-secondary">Ordenar y personalizar</span></a></div>
    </div>
    <div class="row g-4">
        <section class="col-lg-7"><div class="admin-card h-100"><h2 class="h5 fw-bold">Actividad reciente</h2>
            @if ($recentItems->isNotEmpty())<div class="list-group list-group-flush mt-3">@foreach ($recentItems as $item)<a class="list-group-item px-0 d-flex justify-content-between gap-3" href="{{ route('admin.content.edit', ['type' => $item->type, 'id' => $item->id]) }}"><span><strong>{{ $item->title }}</strong><span class="d-block small text-secondary">{{ \App\Enums\ContentType::from($item->type)->label() }}</span></span><span class="badge text-bg-{{ $item->status === 'published' ? 'success' : 'secondary' }} align-self-start">{{ $item->status === 'published' ? 'Publicado' : 'Borrador' }}</span></a>@endforeach</div>@else<p class="text-secondary mt-3 mb-0">Aún no hay contenido editorial.</p>@endif
        </div></section>
        <section class="col-lg-5"><div class="admin-card h-100"><h2 class="h5 fw-bold">Próximas capacitaciones</h2>
            @if ($upcomingTrainings->isNotEmpty())<ul class="list-unstyled mt-3 mb-0">@foreach ($upcomingTrainings as $training)<li class="border-bottom py-3"><a class="fw-semibold" href="{{ route('admin.content.edit', ['type' => 'trainings', 'id' => $training->id]) }}">{{ $training->title }}</a><span class="d-block small text-secondary">{{ $training->starts_at->timezone('America/Guayaquil')->format('d/m/Y H:i') }}</span></li>@endforeach</ul>@else<p class="text-secondary mt-3 mb-0">No hay fechas próximas publicadas.</p>@endif
        </div></section>
    </div>
@endsection
