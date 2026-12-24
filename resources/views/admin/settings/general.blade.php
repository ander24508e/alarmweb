@extends('layouts.admin')

@section('title', 'Configuración institucional')

@section('content')
    @php
        $activeSettingsTab = $errors->any() ? null : (session('active_settings_tab') ?? old('active_tab'));
        $settingsTabs = ['identity', 'homepage', 'contact', 'social'];

        if (! in_array($activeSettingsTab, $settingsTabs, true)) {
            $activeSettingsTab = match (true) {
                $errors->hasAny(['hero_title', 'hero_description', 'hero_cta_label', 'hero_cta_url']) => 'homepage',
                $errors->hasAny(['phone', 'whatsapp', 'email', 'office_hours', 'address', 'location_url', 'preregistration_url', 'contact_is_verified']) => 'contact',
                $errors->hasAny(['social_links', 'social_links.facebook', 'social_links.instagram', 'social_links.youtube', 'social_links.tiktok']) => 'social',
                default => 'identity',
            };
        }
    @endphp
    @cannot('settings.update')
        <div class="alert alert-info d-flex gap-2 align-items-center" role="status"><i class="bi bi-eye" aria-hidden="true"></i> Modo de solo lectura: tu rol puede consultar la configuración, pero no modificarla.</div>
    @endcannot
    <p class="eyebrow mb-2">Portal institucional</p>
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
        <div><h1 class="h2 fw-bold mb-1">Configuración general</h1><p class="text-secondary mb-0">Actualiza la información que se muestra en el portal público.</p></div>
        <a class="btn btn-outline-secondary" href="{{ route('admin.settings.appearance') }}"><i class="bi bi-palette me-1" aria-hidden="true"></i> Editar apariencia</a>
    </div>
    @if ($errors->any())<div class="alert alert-danger" role="alert"><strong>Revisa estos campos:</strong><ul class="mb-0 mt-2">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <div class="row g-4 align-items-start admin-form-layout" data-tab-layout>
        <aside class="col-12 col-xl-4 order-1 order-xl-1">
            <section class="admin-card admin-summary-sticky">
                <p class="eyebrow mb-3">Vista previa</p>
                <div class="settings-summary-logo mb-3" data-settings-logo-preview>
                    @if ($settings->logo_path)
                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($settings->logo_path) }}" alt="{{ $settings->logo_alt }}">
                    @else
                        <i class="bi bi-shield-check" aria-hidden="true"></i>
                    @endif
                </div>
                <h2 class="h5 fw-bold mb-1" data-summary-value="institution_name">{{ $settings->institution_name }}</h2>
                <p class="small text-secondary mb-4" data-summary-value="tagline">{{ $settings->tagline }}</p>
                <div class="admin-summary-block">
                    <p class="eyebrow mb-2">Resumen de contacto</p>
                    <dl class="admin-summary-list mb-0">
                        <div><dt>Correo</dt><dd data-summary-value="email">{{ $settings->email ?: 'Sin configurar' }}</dd></div>
                        <div><dt>Teléfono</dt><dd data-summary-value="phone">{{ $settings->phone ?: 'Sin configurar' }}</dd></div>
                        <div><dt>Dirección</dt><dd data-summary-value="address">{{ $settings->address ?: 'Sin configurar' }}</dd></div>
                    </dl>
                </div>
                <span class="badge rounded-pill mt-3 {{ $settings->contact_is_verified ? 'text-bg-success' : 'text-bg-secondary' }}" data-contact-verification>{{ $settings->contact_is_verified ? 'Contacto confirmado' : 'Contacto pendiente de confirmación' }}</span>
            </section>
        </aside>
        <div class="col-12 col-xl-8 order-2 order-xl-2">
            <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="admin-tabbed-form" data-tabbed-form data-adm-unsaved-guard novalidate>
                @csrf @method('PUT')
                <fieldset class="adm-fieldset" @cannot('settings.update') disabled @endcannot>
                <input type="hidden" name="active_tab" value="{{ $activeSettingsTab }}" data-active-tab-input>
                <div class="admin-tabbar-wrap">
                    <div class="nav nav-pills admin-tabbar" role="tablist" aria-label="Secciones de configuración institucional">
                        <button class="nav-link {{ $activeSettingsTab === 'identity' ? 'active' : '' }}" id="settings-identity-tab" data-bs-toggle="tab" data-bs-target="#settings-identity" data-tab-key="identity" type="button" role="tab" aria-controls="settings-identity" aria-selected="{{ $activeSettingsTab === 'identity' ? 'true' : 'false' }}"><span class="admin-tab-number">1</span> Identidad</button>
                        <button class="nav-link {{ $activeSettingsTab === 'homepage' ? 'active' : '' }}" id="settings-homepage-tab" data-bs-toggle="tab" data-bs-target="#settings-homepage" data-tab-key="homepage" type="button" role="tab" aria-controls="settings-homepage" aria-selected="{{ $activeSettingsTab === 'homepage' ? 'true' : 'false' }}"><span class="admin-tab-number">2</span> Portada</button>
                        <button class="nav-link {{ $activeSettingsTab === 'contact' ? 'active' : '' }}" id="settings-contact-tab" data-bs-toggle="tab" data-bs-target="#settings-contact" data-tab-key="contact" type="button" role="tab" aria-controls="settings-contact" aria-selected="{{ $activeSettingsTab === 'contact' ? 'true' : 'false' }}"><span class="admin-tab-number">3</span> Contacto</button>
                        <button class="nav-link {{ $activeSettingsTab === 'social' ? 'active' : '' }}" id="settings-social-tab" data-bs-toggle="tab" data-bs-target="#settings-social" data-tab-key="social" type="button" role="tab" aria-controls="settings-social" aria-selected="{{ $activeSettingsTab === 'social' ? 'true' : 'false' }}"><span class="admin-tab-number">4</span> Redes sociales</button>
                    </div>
                </div>
                <div class="tab-content admin-tab-content">
                    <section class="tab-pane fade {{ $activeSettingsTab === 'identity' ? 'show active' : '' }}" id="settings-identity" role="tabpanel" aria-labelledby="settings-identity-tab" tabindex="0">
                        <div class="admin-card">
                            <div class="admin-panel-heading"><h2 class="h5 fw-bold mb-1">Identidad institucional</h2><p class="text-secondary mb-0">Nombre, logotipo y elementos que identifican al Consejo.</p></div>
                            <div class="row g-3">
                                <div class="col-md-8"><label class="form-label" for="institution_name">Nombre institucional</label><input class="form-control" id="institution_name" name="institution_name" value="{{ old('institution_name', $settings->institution_name) }}" data-summary-field="institution_name" required></div>
                                <div class="col-md-4"><label class="form-label" for="short_name">Nombre corto</label><input class="form-control" id="short_name" name="short_name" value="{{ old('short_name', $settings->short_name) }}" required></div>
                                <div class="col-12"><label class="form-label" for="tagline">Frase institucional</label><input class="form-control" id="tagline" name="tagline" value="{{ old('tagline', $settings->tagline) }}" data-summary-field="tagline" required></div>
                                <div class="col-md-6"><label class="form-label" for="logo_file">Logotipo (JPG, PNG o WebP, máx. 10 MB)</label><input class="form-control" id="logo_file" name="logo_file" type="file" accept="image/jpeg,image/png,image/webp" data-settings-logo-file><div class="form-text">El archivo actual se conserva si no seleccionas uno nuevo.</div></div>
                                <div class="col-md-6"><label class="form-label" for="logo_alt">Texto alternativo del logotipo</label><input class="form-control" id="logo_alt" name="logo_alt" value="{{ old('logo_alt', $settings->logo_alt) }}" required><label class="form-label mt-3" for="favicon_file">Favicon (PNG o WebP, máx. 2 MB)</label><input class="form-control" id="favicon_file" name="favicon_file" type="file" accept="image/png,image/webp">@if ($settings->favicon_path)<img class="favicon-preview mt-3" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($settings->favicon_path) }}" alt="Favicon actual">@endif</div>
                            </div>
                        </div>
                    </section>
                    <section class="tab-pane fade {{ $activeSettingsTab === 'homepage' ? 'show active' : '' }}" id="settings-homepage" role="tabpanel" aria-labelledby="settings-homepage-tab" tabindex="0">
                        <div class="admin-card">
                            <div class="admin-panel-heading"><h2 class="h5 fw-bold mb-1">Portada</h2><p class="text-secondary mb-0">Título y llamada principal que verá quien visite el portal.</p></div>
                            <div class="row g-3">
                                <div class="col-12"><label class="form-label" for="hero_title">Título principal</label><input class="form-control" id="hero_title" name="hero_title" value="{{ old('hero_title', $settings->hero_title) }}" required></div>
                                <div class="col-12"><label class="form-label" for="hero_description">Descripción</label><textarea class="form-control" id="hero_description" name="hero_description" rows="4" required>{{ old('hero_description', $settings->hero_description) }}</textarea></div>
                                <div class="col-md-6"><label class="form-label" for="hero_cta_label">Texto del botón</label><input class="form-control" id="hero_cta_label" name="hero_cta_label" value="{{ old('hero_cta_label', $settings->hero_cta_label) }}" required></div>
                                <div class="col-md-6"><label class="form-label" for="hero_cta_url">Destino del botón (ruta del portal o HTTPS)</label><input class="form-control" id="hero_cta_url" name="hero_cta_url" value="{{ old('hero_cta_url', $settings->hero_cta_url) }}" required></div>
                            </div>
                        </div>
                    </section>
                    <section class="tab-pane fade {{ $activeSettingsTab === 'contact' ? 'show active' : '' }}" id="settings-contact" role="tabpanel" aria-labelledby="settings-contact-tab" tabindex="0">
                        <div class="admin-card">
                            <div class="admin-panel-heading"><h2 class="h5 fw-bold mb-1">Contacto y ubicación</h2><p class="text-secondary mb-0">Canales de atención, dirección y enlaces geográficos.</p></div>
                            <div class="row g-3">
                                <div class="col-md-6"><label class="form-label" for="phone">Teléfono</label><input class="form-control" id="phone" name="phone" value="{{ old('phone', $settings->phone) }}" inputmode="tel" data-summary-field="phone"></div>
                                <div class="col-md-6"><label class="form-label" for="whatsapp">WhatsApp</label><input class="form-control" id="whatsapp" name="whatsapp" value="{{ old('whatsapp', $settings->whatsapp) }}" inputmode="tel"></div>
                                <div class="col-md-6"><label class="form-label" for="email">Correo electrónico</label><input class="form-control" id="email" name="email" type="email" value="{{ old('email', $settings->email) }}" data-summary-field="email"></div>
                                <div class="col-md-6"><label class="form-label" for="office_hours">Horario de atención</label><input class="form-control" id="office_hours" name="office_hours" value="{{ old('office_hours', $settings->office_hours) }}"></div>
                                <div class="col-12"><label class="form-label" for="address">Dirección</label><textarea class="form-control" id="address" name="address" rows="3" data-summary-field="address">{{ old('address', $settings->address) }}</textarea></div>
                                <div class="col-md-6"><label class="form-label" for="location_url">Enlace de ubicación (HTTPS)</label><input class="form-control" id="location_url" name="location_url" type="url" value="{{ old('location_url', $settings->location_url) }}" placeholder="https://"></div>
                                <div class="col-md-6"><label class="form-label" for="preregistration_url">Enlace de prerregistro (HTTPS)</label><input class="form-control" id="preregistration_url" name="preregistration_url" type="url" value="{{ old('preregistration_url', $settings->preregistration_url) }}" placeholder="https://"></div>
                                <div class="col-12"><input type="hidden" name="contact_is_verified" value="0"><div class="form-check form-switch"><input class="form-check-input" id="contact_is_verified" name="contact_is_verified" type="checkbox" value="1" @checked(old('contact_is_verified', $settings->contact_is_verified)) data-contact-verified><label class="form-check-label" for="contact_is_verified">Confirmé con el área responsable que los datos de contacto y enlaces se pueden publicar.</label></div><div class="form-text">Los datos permanecen ocultos al público hasta confirmar su publicación.</div></div>
                            </div>
                        </div>
                    </section>
                    <section class="tab-pane fade {{ $activeSettingsTab === 'social' ? 'show active' : '' }}" id="settings-social" role="tabpanel" aria-labelledby="settings-social-tab" tabindex="0">
                        <div class="admin-card">
                            <div class="admin-panel-heading"><h2 class="h5 fw-bold mb-1">Redes sociales</h2><p class="text-secondary mb-0">Se publican únicamente enlaces seguros HTTPS.</p></div>
                            <div class="row g-3">
                                @foreach (['facebook' => 'Facebook', 'instagram' => 'Instagram', 'youtube' => 'YouTube', 'tiktok' => 'TikTok'] as $key => $label)
                                    <div class="col-md-6"><label class="form-label" for="social_{{ $key }}">{{ $label }} (HTTPS)</label><input class="form-control" id="social_{{ $key }}" name="social_links[{{ $key }}]" type="url" value="{{ old('social_links.'.$key, $settings->social_links[$key] ?? '') }}" placeholder="https://"></div>
                                @endforeach
                            </div>
                        </div>
                    </section>
                </div>
                </fieldset>
                @can('settings.update')
                <x-admin.form-actions><button class="btn btn-institutional" type="submit"><i class="bi bi-check2" aria-hidden="true"></i> Guardar configuración</button></x-admin.form-actions>
                @endcan
            </form>
        </div>
    </div>
@endsection
