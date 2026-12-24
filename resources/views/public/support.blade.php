@extends('layouts.public')

@section('title', 'Soporte · '.$settings->short_name)
@section('description', 'Déjanos tu consulta o reporte y el '.$settings->institution_name.' te responderá.')

@section('content')
    {{-- Página compacta: en escritorio cabe completa en la pantalla, sin desplazarse. --}}
    <div class="support-page">
        <header class="public-page-heading support-heading">
            <div class="container">
                <p class="eyebrow mb-1">Atención ciudadana</p>
                <h1 class="fw-bold mb-1">Soporte</h1>
                <p class="lead mb-0">Déjanos tu consulta, sugerencia o reporte y te responderemos por correo o teléfono.</p>
            </div>
        </header>

        <section class="container support-body">
            <div class="row g-3 g-lg-4 align-items-stretch">
                <div class="col-lg-8">
                    <div class="contact-card support-card h-100">
                        @if (session('support_sent'))
                            <div class="support-sent" role="status">
                                <i class="bi bi-check-circle" aria-hidden="true"></i>
                                <div>
                                    <h2 class="h5 fw-bold mb-1">Tu mensaje fue recibido</h2>
                                    <p class="mb-3">Gracias por escribirnos. Te responderemos lo antes posible a los datos que nos dejaste.</p>
                                    <a class="btn btn-outline-secondary btn-sm" href="{{ route('support.show') }}">Enviar otro mensaje</a>
                                </div>
                            </div>
                        @else
                            @if ($errors->any())
                                <div class="alert alert-danger py-2 small" role="alert">Revisa los campos marcados antes de enviar.</div>
                            @endif

                            <form class="support-form" method="POST" action="{{ route('support.store') }}" novalidate>
                                @csrf
                                <div class="support-trap" aria-hidden="true">
                                    <label for="support-website">Sitio web</label>
                                    <input id="support-website" type="text" name="website" tabindex="-1" autocomplete="off">
                                </div>

                                <div class="row g-2 g-md-3">
                                    <div class="col-md-6">
                                        <label class="form-label" for="support-name">Nombre completo <span class="text-danger">*</span></label>
                                        <input class="form-control @error('name') is-invalid @enderror" id="support-name" type="text" name="name" value="{{ old('name') }}" maxlength="120" autocomplete="name" required>
                                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="support-email">Correo electrónico <span class="text-danger">*</span></label>
                                        <input class="form-control @error('email') is-invalid @enderror" id="support-email" type="email" name="email" value="{{ old('email') }}" maxlength="160" autocomplete="email" required>
                                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="support-phone">Teléfono <span class="text-secondary fw-normal small">(opcional)</span></label>
                                        <input class="form-control @error('phone') is-invalid @enderror" id="support-phone" type="tel" name="phone" value="{{ old('phone') }}" maxlength="30" autocomplete="tel">
                                        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="support-subject">Asunto <span class="text-danger">*</span></label>
                                        <select class="form-select @error('subject') is-invalid @enderror" id="support-subject" name="subject" required>
                                            <option value="" disabled @selected(! old('subject'))>Selecciona una opción</option>
                                            @foreach ($subjects as $value => $label)
                                                <option value="{{ $value }}" @selected(old('subject') === $value)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        @error('subject')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label" for="support-message">Mensaje <span class="text-danger">*</span></label>
                                        <textarea class="form-control @error('message') is-invalid @enderror" id="support-message" name="message" rows="3" minlength="10" maxlength="3000" required>{{ old('message') }}</textarea>
                                        @error('message')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-12 support-submit-row">
                                        <div class="form-check mb-0">
                                            <input class="form-check-input @error('privacy') is-invalid @enderror" id="support-privacy" type="checkbox" name="privacy" value="1" @checked(old('privacy')) required>
                                            <label class="form-check-label small" for="support-privacy">Acepto que el Consejo use estos datos solo para responder mi mensaje. <span class="text-danger">*</span></label>
                                            @error('privacy')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        </div>
                                        <button class="btn btn-institutional px-4" type="submit"><i class="bi bi-send me-2" aria-hidden="true"></i>Enviar mensaje</button>
                                    </div>
                                </div>
                            </form>
                        @endif
                    </div>
                </div>
                <div class="col-lg-4">
                    <aside class="contact-card support-card h-100" aria-labelledby="support-tips-title">
                        <h2 class="h6 fw-bold mb-0" id="support-tips-title">Antes de escribir</h2>
                        <ul class="support-tips list-unstyled mb-0">
                            <li><i class="bi bi-exclamation-triangle" aria-hidden="true"></i><span>Si es una <strong>emergencia</strong>, llama al <a href="tel:911">911</a>. Este formulario no es un canal de emergencias.</span></li>
                            <li><i class="bi bi-question-circle" aria-hidden="true"></i><span>Revisa las <a href="{{ route('faq.index') }}">preguntas frecuentes</a>: quizá tu duda ya tiene respuesta.</span></li>
                            <li><i class="bi bi-telephone" aria-hidden="true"></i><span>También puedes usar los <a href="{{ route('contact.show') }}">canales de contacto</a> institucionales.</span></li>
                        </ul>
                        <p class="support-required small mb-0">Los campos con <span class="text-danger">*</span> son obligatorios.</p>
                    </aside>
                </div>
            </div>
        </section>
    </div>
@endsection
