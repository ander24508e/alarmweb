@extends('layouts.admin')

@section('title', 'Apariencia')

@section('content')
    @php
        $hasSectionErrors = collect($errors->keys())->contains(fn ($key) => str_starts_with($key, 'sections.'));
        $hasThemeErrors = $errors->has('font_family') || collect($errors->keys())->contains(fn ($key) => str_starts_with($key, 'colors.'));
        $activeAppearanceTab = $errors->any() ? null : (session('active_appearance_tab') ?? old('active_tab'));

        if (! in_array($activeAppearanceTab, ['theme', 'sections'], true)) {
            $activeAppearanceTab = $hasThemeErrors ? 'theme' : ($hasSectionErrors ? 'sections' : 'theme');
        }
    @endphp
    @cannot('settings.update')
        <div class="alert alert-info d-flex gap-2 align-items-center" role="status"><i class="bi bi-eye" aria-hidden="true"></i> Modo de solo lectura: tu rol puede consultar la configuración, pero no modificarla.</div>
    @endcannot
    <p class="eyebrow mb-2">Personalización visual</p>
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4"><div><h1 class="h2 fw-bold mb-1">Apariencia</h1><p class="text-secondary mb-0">Personaliza la identidad visual y organiza los módulos de la portada.</p></div><a class="btn btn-outline-secondary" href="{{ route('admin.settings.edit') }}">Configuración general</a></div>
    @if ($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
    <div class="admin-tab-layout" data-tab-layout>
        <div class="admin-tabbar-wrap">
            <div class="nav nav-pills admin-tabbar" role="tablist" aria-label="Opciones de apariencia">
                <button class="nav-link {{ $activeAppearanceTab === 'theme' ? 'active' : '' }}" id="appearance-theme-tab" data-bs-toggle="tab" data-bs-target="#appearance-theme" data-tab-key="theme" type="button" role="tab" aria-controls="appearance-theme" aria-selected="{{ $activeAppearanceTab === 'theme' ? 'true' : 'false' }}"><span class="admin-tab-number">1</span> Colores y tipografía</button>
                <button class="nav-link {{ $activeAppearanceTab === 'sections' ? 'active' : '' }}" id="appearance-sections-tab" data-bs-toggle="tab" data-bs-target="#appearance-sections" data-tab-key="sections" type="button" role="tab" aria-controls="appearance-sections" aria-selected="{{ $activeAppearanceTab === 'sections' ? 'true' : 'false' }}"><span class="admin-tab-number">2</span> Secciones de portada</button>
            </div>
        </div>
        <div class="tab-content admin-tab-content">
            <section class="tab-pane fade {{ $activeAppearanceTab === 'theme' ? 'show active' : '' }}" id="appearance-theme" role="tabpanel" aria-labelledby="appearance-theme-tab" tabindex="0">
                <div class="row g-4 align-items-start">
                    <div class="col-12 col-xl-7">
                        <form method="POST" action="{{ route('admin.settings.appearance.update') }}" class="admin-card vstack gap-4" data-tabbed-form data-adm-unsaved-guard novalidate>
                            @csrf @method('PUT')
                            <fieldset class="adm-fieldset" @cannot('settings.update') disabled @endcannot>
                            <input type="hidden" name="active_tab" value="theme" data-active-tab-input>
                            <div><h2 class="h5 fw-bold">Paleta institucional</h2><p class="text-secondary small">Selecciona los colores del logotipo. Solo se aceptan colores HEX.</p><div class="row g-3">
                                @php($colorLabels = ['primary' => 'Principal', 'secondary' => 'Secundario', 'success' => 'Confirmación', 'danger' => 'Alerta', 'accent' => 'Campaña', 'background' => 'Fondo'])
                                @foreach ($colorLabels as $key => $label)
                                    <div class="col-6 col-md-4"><label class="form-label d-block" for="color_{{ $key }}">{{ $label }}</label><div class="d-flex align-items-center gap-2"><input class="form-control form-control-color" id="color_{{ $key }}" name="colors[{{ $key }}]" type="color" value="{{ old('colors.'.$key, $settings->themeColor($key)) }}" data-theme-color="{{ $key }}" data-default="{{ $defaults[$key] }}" title="Seleccionar {{ strtolower($label) }}"><code>{{ old('colors.'.$key, $settings->themeColor($key)) }}</code></div></div>
                                @endforeach
                            </div></div>
                            <div><label class="form-label fw-semibold" for="font_family">Tipografía</label><select class="form-select" id="font_family" name="font_family" required>@foreach ($fonts as $key => $label)<option value="{{ $key }}" @selected(old('font_family', $settings->font_family) === $key)>{{ $label }}</option>@endforeach</select></div>
                            </fieldset>
                            @can('settings.update')
                            <div class="d-flex flex-wrap gap-2"><button class="btn btn-institutional" type="submit">Guardar y publicar</button><button class="btn btn-outline-secondary" type="button" data-theme-reset>Restaurar paleta inicial</button></div>
                            @endcan
                        </form>
                    </div>
                    <div class="col-12 col-xl-5"><section class="admin-card theme-preview admin-summary-sticky" data-theme-preview>
                        <p class="eyebrow">Vista previa</p><div class="theme-preview-head"><strong>{{ $settings->short_name }}</strong><span>Portal institucional</span></div>
                        <h2 class="h3 fw-bold mt-4">{{ $settings->hero_title }}</h2><p class="text-secondary">{{ $settings->hero_description }}</p>
                        <button class="btn btn-preview-primary me-2" type="button">Acción principal</button><button class="btn btn-preview-accent" type="button">Campaña</button>
                        <div class="theme-swatches mt-4"><span>Prevención</span><span>Comunidad</span><span>Seguridad</span></div>
                    </section></div>
                </div>
            </section>
            <section class="tab-pane fade {{ $activeAppearanceTab === 'sections' ? 'show active' : '' }}" id="appearance-sections" role="tabpanel" aria-labelledby="appearance-sections-tab" tabindex="0">
                <form method="POST" action="{{ route('admin.settings.sections.update') }}" class="admin-card" data-tabbed-form data-adm-unsaved-guard novalidate>
                    @csrf @method('PUT')
                    <fieldset class="adm-fieldset" @cannot('settings.update') disabled @endcannot>
                    <input type="hidden" name="active_tab" value="sections" data-active-tab-input>
                    <div class="admin-panel-heading"><h2 class="h5 fw-bold mb-1">Secciones de la portada</h2><p class="text-secondary mb-0">Activa, oculta y ordena los módulos del inicio.</p></div>
                    <div class="table-responsive"><table class="table align-middle"><thead><tr><th scope="col">Sección</th><th scope="col">Visible</th><th scope="col" style="width: 150px">Orden</th></tr></thead><tbody>
                        @foreach ($sections as $section)
                            <tr><th scope="row">{{ $section->title }}</th><td><input type="hidden" name="sections[{{ $section->id }}][is_visible]" value="0"><div class="form-check form-switch"><input class="form-check-input" id="section_{{ $section->id }}" name="sections[{{ $section->id }}][is_visible]" type="checkbox" value="1" @checked($section->is_visible)><label class="visually-hidden" for="section_{{ $section->id }}">Mostrar {{ $section->title }}</label></div></td><td><label class="visually-hidden" for="position_{{ $section->id }}">Orden de {{ $section->title }}</label><input class="form-control form-control-sm" id="position_{{ $section->id }}" name="sections[{{ $section->id }}][position]" type="number" min="0" max="1000" value="{{ $section->position }}" required></td></tr>
                        @endforeach
                    </tbody></table></div>
                    </fieldset>
                    @can('settings.update')
                    <button class="btn btn-institutional" type="submit">Guardar secciones</button>
                    @endcan
                </form>
            </section>
        </div>
    </div>
@endsection
