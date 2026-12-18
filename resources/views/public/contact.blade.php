@extends('layouts.public')

@section('title', 'Contacto · '.$settings->short_name)
@section('description', 'Canales de contacto del '.$settings->institution_name)

@section('content')
    <header class="public-page-heading"><div class="container py-5"><p class="eyebrow">Atención ciudadana</p><h1 class="display-5 fw-bold">Contacto</h1><p class="lead mb-0">Comunícate con el Consejo de Seguridad Ciudadana Municipal de Santo Domingo.</p></div></header>
    <section class="container py-5 py-lg-6"><div class="row g-4">
        <div class="col-lg-7"><div class="contact-card h-100">
            @if ($settings->contact_is_verified)
                @if ($settings->phone)<div class="contact-row"><i class="bi bi-telephone" aria-hidden="true"></i><div><h2 class="h6 fw-bold">Teléfono</h2><a href="tel:{{ preg_replace('/[^0-9+]/', '', $settings->phone) }}">{{ $settings->phone }}</a></div></div>@endif
                @if ($settings->whatsapp)<div class="contact-row"><i class="bi bi-whatsapp" aria-hidden="true"></i><div><h2 class="h6 fw-bold">WhatsApp</h2><p class="mb-0">{{ $settings->whatsapp }}</p></div></div>@endif
                @if ($settings->email)<div class="contact-row"><i class="bi bi-envelope" aria-hidden="true"></i><div><h2 class="h6 fw-bold">Correo electrónico</h2><a href="mailto:{{ $settings->email }}">{{ $settings->email }}</a></div></div>@endif
                @if ($settings->address)<div class="contact-row"><i class="bi bi-geo-alt" aria-hidden="true"></i><div><h2 class="h6 fw-bold">Dirección</h2><p class="mb-0">{{ $settings->address }}</p>@if ($settings->location_url)<a href="{{ $settings->location_url }}" target="_blank" rel="noopener noreferrer">Ver ubicación <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i></a>@endif</div></div>@endif
                @if ($settings->office_hours)<div class="contact-row"><i class="bi bi-clock" aria-hidden="true"></i><div><h2 class="h6 fw-bold">Horario de atención</h2><p class="mb-0">{{ $settings->office_hours }}</p></div></div>@endif
                @if (! $settings->phone && ! $settings->whatsapp && ! $settings->email && ! $settings->address)<p class="text-secondary mb-0">Los canales de atención se publicarán cuando estén confirmados.</p>@endif
            @else
                <div class="contact-pending"><i class="bi bi-shield-lock" aria-hidden="true"></i><h2 class="h5 fw-bold mt-3">Canales de contacto en validación</h2><p class="mb-0">La información de contacto institucional se mostrará aquí después de que el área responsable la confirme.</p></div>
            @endif
        </div></div>
        <div class="col-lg-5"><div class="contact-card h-100"><h2 class="h5 fw-bold">Canales institucionales</h2><p class="text-secondary">Sigue las publicaciones oficiales del Consejo.</p>@if ($settings->social_links && count(array_filter($settings->social_links)))<ul class="social-list list-unstyled">@foreach ($settings->social_links as $network => $url)@if ($url)<li><a href="{{ $url }}" target="_blank" rel="noopener noreferrer"><i class="bi bi-{{ $network }} me-2" aria-hidden="true"></i>{{ ucfirst($network) }}</a></li>@endif @endforeach</ul>@else<p class="text-secondary mb-0">Las redes institucionales se agregarán cuando sus enlaces estén confirmados.</p>@endif</div></div>
    </div></section>
@endsection
