@extends('layouts.admin')

@section('title', ($editing ? 'Editar' : 'Crear').' '.$contentType->singularLabel())

@section('heading')
    @php($headingListUrl = route('admin.content.index', ['type' => $contentType->value]).(($back ?? '') !== '' ? '?'.$back : ''))
    <x-admin.page-header :title="($editing ? 'Editar' : 'Crear').' '.mb_strtolower($contentType->singularLabel())">
        <x-slot:actions>
            <a class="btn btn-outline-light" href="{{ $headingListUrl }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> Volver a {{ mb_strtolower($contentType->label()) }}</a>
            @if ($editing && $item->isPubliclyVisible() && $item->publicUrl())
                <a class="btn btn-outline-light" href="{{ $item->publicUrl() }}" target="_blank" rel="noopener noreferrer"><i class="bi bi-eye" aria-hidden="true"></i> Ver en el portal</a>
            @endif
        </x-slot:actions>
    </x-admin.page-header>
@endsection

@section('content')
    @php
        $hasSpecificTab = in_array($contentType->value, ['trainings', 'documents'], true)
            || ($contentType->value === 'pages' && old('slug', $item->slug) === 'alerta-global');
        $contentTabs = ['content', 'image', 'publication', 'seo'];

        if ($hasSpecificTab) {
            array_splice($contentTabs, 1, 0, ['details']);
        }

        $activeContentTab = $errors->any() ? null : (session('active_content_tab') ?? old('active_tab'));
        if (! in_array($activeContentTab, $contentTabs, true)) {
            $activeContentTab = match (true) {
                $errors->hasAny(['status', 'published_at', 'sort_order', 'is_featured', 'is_demo']) => 'publication',
                $errors->hasAny(['image_file', 'image_alt']) => 'image',
                $errors->hasAny(['external_url', 'seo_title', 'seo_description']) => 'seo',
                $errors->hasAny(['starts_at', 'ends_at', 'location', 'address', 'audience', 'capacity', 'registration_url', 'whatsapp_url', 'document_file', 'android_url', 'ios_url', 'qr_file']) => 'details',
                default => 'content',
            };
        }
        $statusLabels = $contentType->statuses();
        $currentStatus = old('status', $item->status ?: 'draft');
        $statusBadgeStyle = match ($currentStatus) {
            'published', 'completed' => 'success',
            'cancelled' => 'danger',
            'archived' => 'dark',
            'rescheduled' => 'warning',
            default => 'secondary',
        };
    @endphp
    @php
        $back = $back ?? '';
        $listUrl = route('admin.content.index', ['type' => $contentType->value]).($back !== '' ? '?'.$back : '');
    @endphp
    @if ($errors->any())<div class="alert alert-danger" role="alert"><strong>Revisa estos campos:</strong><ul class="mb-0 mt-2">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <div class="row g-3 align-items-start admin-form-layout" data-tab-layout>
        <aside class="col-12 col-xl-4 order-1 order-xl-1">
            <section class="admin-card admin-summary-sticky">
                <p class="eyebrow mb-3">Resumen</p>
                <div class="content-summary-image mb-3" data-content-preview-image-wrap>
                    @if ($item->image_path)
                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($item->image_path) }}" alt="{{ $item->image_alt ?? '' }}" data-content-preview-image>
                    @else
                        <div data-content-preview-placeholder><i class="bi bi-image" aria-hidden="true"></i><span>Sin imagen</span></div>
                    @endif
                </div>
                <h2 class="h5 fw-bold mb-2" data-content-preview-title>{{ old('title', $item->title) ?: 'Sin título' }}</h2>
                <p class="small text-secondary mb-3" data-content-preview-excerpt>{{ old('excerpt', $item->excerpt) ?: 'El resumen del contenido aparecerá aquí.' }}</p>
                <div class="d-flex flex-wrap gap-2 mb-3"><span class="badge rounded-pill text-bg-{{ $statusBadgeStyle }}" data-content-preview-status>{{ $statusLabels[$currentStatus] ?? $currentStatus }}</span>@if ($editing)<span class="badge rounded-pill text-bg-light">Editando</span>@endif</div>
                <dl class="admin-summary-list mb-0"><div><dt>Dirección corta</dt><dd data-content-preview-slug>{{ old('slug', $item->slug) ?: 'pendiente' }}</dd></div><div><dt>Tipo</dt><dd>{{ $contentType->label() }}</dd></div></dl>
            </section>
        </aside>
        <div class="col-12 col-xl-8 order-2 order-xl-2">
            <form method="POST" action="{{ $editing ? route('admin.content.update', ['type' => $contentType->value, 'id' => $item->id]) : route('admin.content.store', ['type' => $contentType->value]) }}" enctype="multipart/form-data" class="admin-tabbed-form" data-tabbed-form data-adm-unsaved-guard novalidate>
                @csrf @if ($editing) @method('PUT') @endif
                <input type="hidden" name="back" value="{{ $back }}">
                <input type="hidden" name="active_tab" value="{{ $activeContentTab }}" data-active-tab-input>
                <div class="admin-tabbar-wrap">
                    <div class="nav nav-pills admin-tabbar" role="tablist" aria-label="Pasos del contenido">
                        <button class="nav-link {{ $activeContentTab === 'content' ? 'active' : '' }}" id="content-main-tab" data-bs-toggle="tab" data-bs-target="#content-main" data-tab-key="content" type="button" role="tab" aria-controls="content-main" aria-selected="{{ $activeContentTab === 'content' ? 'true' : 'false' }}"><span class="admin-tab-number">1</span> Contenido</button>
                        @if ($hasSpecificTab)<button class="nav-link {{ $activeContentTab === 'details' ? 'active' : '' }}" id="content-details-tab" data-bs-toggle="tab" data-bs-target="#content-details" data-tab-key="details" type="button" role="tab" aria-controls="content-details" aria-selected="{{ $activeContentTab === 'details' ? 'true' : 'false' }}"><span class="admin-tab-number">2</span> Detalles</button>@endif
                        <button class="nav-link {{ $activeContentTab === 'image' ? 'active' : '' }}" id="content-image-tab" data-bs-toggle="tab" data-bs-target="#content-image" data-tab-key="image" type="button" role="tab" aria-controls="content-image" aria-selected="{{ $activeContentTab === 'image' ? 'true' : 'false' }}"><i class="bi bi-image me-1" aria-hidden="true"></i> Imagen</button>
                        <button class="nav-link {{ $activeContentTab === 'publication' ? 'active' : '' }}" id="content-publication-tab" data-bs-toggle="tab" data-bs-target="#content-publication" data-tab-key="publication" type="button" role="tab" aria-controls="content-publication" aria-selected="{{ $activeContentTab === 'publication' ? 'true' : 'false' }}"><i class="bi bi-send me-1" aria-hidden="true"></i> Publicación</button>
                        <button class="nav-link {{ $activeContentTab === 'seo' ? 'active' : '' }}" id="content-seo-tab" data-bs-toggle="tab" data-bs-target="#content-seo" data-tab-key="seo" type="button" role="tab" aria-controls="content-seo" aria-selected="{{ $activeContentTab === 'seo' ? 'true' : 'false' }}"><i class="bi bi-search me-1" aria-hidden="true"></i> Buscadores</button>
                    </div>
                </div>
                <div class="tab-content admin-tab-content">
                    <section class="tab-pane fade {{ $activeContentTab === 'content' ? 'show active' : '' }}" id="content-main" role="tabpanel" aria-labelledby="content-main-tab" tabindex="0">
                        <div class="admin-card">
                            <div class="admin-panel-heading"><h2 class="h5 fw-bold mb-1">Información principal</h2><p class="text-secondary mb-0">Escribe el contenido que se mostrará en el portal.</p></div>
                            <div class="row g-3">
                                <div class="col-md-8"><label class="form-label" for="title">Título <span class="text-danger" aria-hidden="true">*</span></label><input class="form-control" id="title" name="title" value="{{ old('title', $item->title) }}" maxlength="180" data-content-preview-field="title" required></div>
                                <div class="col-md-4"><label class="form-label" for="slug">Dirección corta (slug)</label><input class="form-control" id="slug" name="slug" value="{{ old('slug', $item->slug) }}" maxlength="200" pattern="[A-Za-z0-9_-]+" data-content-preview-field="slug" required><div class="form-text">Usa letras sin tildes, números y guiones.</div></div>
                                <div class="col-md-8"><label class="form-label" for="excerpt">Resumen</label><textarea class="form-control" id="excerpt" name="excerpt" rows="3" maxlength="1000" data-content-preview-field="excerpt">{{ old('excerpt', $item->excerpt) }}</textarea></div>
                                <div class="col-md-4"><label class="form-label" for="category">Categoría</label><input class="form-control" id="category" name="category" value="{{ old('category', $item->category) }}" maxlength="120"></div>
                                <div class="col-12"><label class="form-label" for="body">Contenido o respuesta</label><textarea class="form-control" id="body" name="body" rows="8" maxlength="30000">{{ old('body', $item->body) }}</textarea><div class="form-text">Se almacena como texto y se presenta escapando etiquetas HTML.</div></div>
                            </div>
                        </div>
                    </section>
                    @if ($hasSpecificTab)
                        <section class="tab-pane fade {{ $activeContentTab === 'details' ? 'show active' : '' }}" id="content-details" role="tabpanel" aria-labelledby="content-details-tab" tabindex="0">
                            @if ($contentType->value === 'trainings')
                                <div class="admin-card"><div class="admin-panel-heading"><h2 class="h5 fw-bold mb-1">Datos de la capacitación</h2><p class="text-secondary mb-0">Fechas, lugar y forma de participar.</p></div><div class="row g-3">
                                    <div class="col-md-6"><label class="form-label" for="starts_at">Inicio</label><input class="form-control" id="starts_at" name="starts_at" type="datetime-local" value="{{ old('starts_at', $item->starts_at?->format('Y-m-d\TH:i')) }}"></div>
                                    <div class="col-md-6"><label class="form-label" for="ends_at">Fin</label><input class="form-control" id="ends_at" name="ends_at" type="datetime-local" value="{{ old('ends_at', $item->ends_at?->format('Y-m-d\TH:i')) }}"></div>
                                    <div class="col-md-6"><label class="form-label" for="location">Lugar</label><input class="form-control" id="location" name="location" value="{{ old('location', $item->location) }}" maxlength="180"></div>
                                    <div class="col-md-6"><label class="form-label" for="address">Dirección</label><input class="form-control" id="address" name="address" value="{{ old('address', $item->address) }}" maxlength="255"></div>
                                    <div class="col-md-6"><label class="form-label" for="audience">Público objetivo</label><input class="form-control" id="audience" name="audience" value="{{ old('audience', $item->audience) }}" maxlength="180"></div>
                                    <div class="col-md-6"><label class="form-label" for="capacity">Cupos</label><input class="form-control" id="capacity" name="capacity" type="number" min="1" max="65535" value="{{ old('capacity', $item->capacity) }}"></div>
                                    <div class="col-md-6"><label class="form-label" for="registration_url">Enlace de prerregistro HTTPS</label><input class="form-control" id="registration_url" name="registration_url" type="url" value="{{ old('registration_url', $item->registration_url) }}" maxlength="2048"></div>
                                    <div class="col-md-6"><label class="form-label" for="whatsapp_url">Enlace de WhatsApp HTTPS</label><input class="form-control" id="whatsapp_url" name="whatsapp_url" type="url" value="{{ old('whatsapp_url', $item->whatsapp_url) }}" maxlength="2048"></div>
                                </div></div>
                            @elseif ($contentType->value === 'documents')
                                <div class="admin-card"><div class="admin-panel-heading"><h2 class="h5 fw-bold mb-1">Documento PDF</h2><p class="text-secondary mb-0">Carga o reemplaza el archivo institucional.</p></div>@if ($item->document_path)<p>Archivo actual: <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($item->document_path) }}" target="_blank" rel="noopener noreferrer">Abrir PDF</a></p>@endif<label class="form-label" for="document_file">{{ $item->document_path ? 'Reemplazar PDF' : 'Seleccionar PDF' }}</label><input class="form-control" id="document_file" name="document_file" type="file" accept="application/pdf" @required(! $item->document_path)><div class="form-text">PDF, máximo 10 MB. No cargues documentos personales o confidenciales.</div></div>
                            @elseif ($contentType->value === 'pages' && old('slug', $item->slug) === 'alerta-global')
                                <div class="admin-card"><div class="admin-panel-heading"><h2 class="h5 fw-bold mb-1">Enlaces oficiales de Alerta Global</h2><p class="text-secondary mb-0">Agrega solo enlaces confirmados por la institución.</p></div><div class="row g-3">
                                    <div class="col-md-6"><label class="form-label" for="android_url">Descarga Android</label><input class="form-control" id="android_url" name="android_url" type="url" value="{{ old('android_url', $item->meta['android_url'] ?? '') }}" maxlength="2048" placeholder="https://play.google.com/..."></div>
                                    <div class="col-md-6"><label class="form-label" for="ios_url">Descarga iOS</label><input class="form-control" id="ios_url" name="ios_url" type="url" value="{{ old('ios_url', $item->meta['ios_url'] ?? '') }}" maxlength="2048" placeholder="https://apps.apple.com/..."></div>
                                    <div class="col-md-6"><label class="form-label" for="qr_file">QR oficial de descarga (PNG)</label><input class="form-control" id="qr_file" name="qr_file" type="file" accept="image/png"><div class="form-text">Hasta 2 MB. Confirma que el QR dirige al enlace oficial.</div></div>
                                    @if ($item->meta['qr_path'] ?? false)<div class="col-md-6"><img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($item->meta['qr_path']) }}" alt="Código QR oficial de Alerta Global" width="140" height="140"></div>@endif
                                </div></div>
                            @endif
                        </section>
                    @endif
                    <section class="tab-pane fade {{ $activeContentTab === 'image' ? 'show active' : '' }}" id="content-image" role="tabpanel" aria-labelledby="content-image-tab" tabindex="0">
                        <div class="admin-card"><div class="admin-panel-heading"><h2 class="h5 fw-bold mb-1">Imagen</h2><p class="text-secondary mb-0">Añade una imagen representativa y su descripción accesible.</p></div>
                            @if ($item->image_path)<img class="content-form-current-image rounded mb-3" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($item->image_path) }}" alt="{{ $item->image_alt }}">@endif
                            <div class="row g-3"><div class="col-md-6"><label class="form-label" for="image_file">{{ $item->image_path ? 'Reemplazar imagen' : 'Subir imagen' }}</label><input class="form-control" id="image_file" name="image_file" type="file" accept="image/jpeg,image/png,image/webp" data-content-preview-file><div class="form-text">JPG, PNG o WebP, hasta 10 MB.</div></div><div class="col-md-6"><label class="form-label" for="image_alt">Texto alternativo</label><input class="form-control" id="image_alt" name="image_alt" value="{{ old('image_alt', $item->image_alt) }}" maxlength="255"><div class="form-text">Describe la imagen; se solicita al subir una imagen nueva.</div></div></div>
                        </div>
                    </section>
                    <section class="tab-pane fade {{ $activeContentTab === 'publication' ? 'show active' : '' }}" id="content-publication" role="tabpanel" aria-labelledby="content-publication-tab" tabindex="0">
                        <div class="admin-card"><div class="admin-panel-heading"><h2 class="h5 fw-bold mb-1">Publicación</h2><p class="text-secondary mb-0">Controla cuándo y cómo aparecerá este contenido.</p></div><div class="row g-3">
                            <div class="col-md-4"><label class="form-label" for="status">Estado</label><select class="form-select" id="status" name="status" data-content-preview-status-input required>@foreach ($statusLabels as $value => $label)<option value="{{ $value }}" @selected($currentStatus === $value)>{{ $label }}</option>@endforeach</select></div>
                            <div class="col-md-4"><label class="form-label" for="published_at">Fecha de publicación</label><input class="form-control" id="published_at" name="published_at" type="datetime-local" value="{{ old('published_at', $item->published_at?->format('Y-m-d\TH:i')) }}"><div class="form-text">Si publicas ahora y lo dejas vacío, se usa la fecha actual.</div></div>
                            <div class="col-md-4"><label class="form-label" for="sort_order">Orden</label><input class="form-control" id="sort_order" name="sort_order" type="number" min="0" max="65535" value="{{ old('sort_order', $item->sort_order ?? 0) }}"></div>
                            <div class="col-md-6"><input type="hidden" name="is_featured" value="0"><div class="form-check form-switch"><input class="form-check-input" id="is_featured" name="is_featured" type="checkbox" value="1" @checked(old('is_featured', $item->is_featured))><label class="form-check-label" for="is_featured">Destacar en el portal</label></div></div>
                            <div class="col-md-6"><input type="hidden" name="is_demo" value="0"><div class="form-check form-switch"><input class="form-check-input" id="is_demo" name="is_demo" type="checkbox" value="1" @checked(old('is_demo', $item->is_demo))><label class="form-check-label" for="is_demo">Marcar como contenido de demostración</label></div></div>
                        </div></div>
                    </section>
                    <section class="tab-pane fade {{ $activeContentTab === 'seo' ? 'show active' : '' }}" id="content-seo" role="tabpanel" aria-labelledby="content-seo-tab" tabindex="0">
                        <div class="admin-card"><div class="admin-panel-heading"><h2 class="h5 fw-bold mb-1">Enlaces y buscadores</h2><p class="text-secondary mb-0">Completa los metadatos y enlaces relacionados.</p></div><div class="row g-3">
                            <div class="col-12"><label class="form-label" for="external_url">Enlace externo HTTPS</label><input class="form-control" id="external_url" name="external_url" type="url" value="{{ old('external_url', $item->external_url) }}" maxlength="2048"></div>
                            <div class="col-md-6"><label class="form-label" for="seo_title">Título para buscadores</label><input class="form-control" id="seo_title" name="seo_title" value="{{ old('seo_title', $item->seo_title) }}" maxlength="180"></div>
                            <div class="col-md-6"><label class="form-label" for="seo_description">Descripción para buscadores</label><textarea class="form-control" id="seo_description" name="seo_description" rows="3" maxlength="320">{{ old('seo_description', $item->seo_description) }}</textarea></div>
                        </div></div>
                    </section>
                </div>
                <x-admin.form-actions>
                    <a class="btn btn-outline-secondary" href="{{ $listUrl }}">Cancelar</a>
                    <button class="btn btn-institutional" type="submit"><i class="bi bi-check2" aria-hidden="true"></i> {{ $editing ? 'Guardar cambios' : 'Crear contenido' }}</button>
                </x-admin.form-actions>
            </form>
        </div>
    </div>
@endsection
