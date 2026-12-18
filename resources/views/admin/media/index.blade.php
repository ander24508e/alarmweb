@extends('layouts.admin')

@section('title', 'Biblioteca multimedia')

@section('content')
    @php
        $activeMediaTab = $errors->any()
            ? (old('active_tab') ?? session('active_media_tab') ?? 'upload')
            : (session('active_media_tab') ?? old('active_tab', request('tab', 'upload')));
        if (! in_array($activeMediaTab, ['upload', 'library'], true)) {
            $activeMediaTab = 'upload';
        }
    @endphp
    <p class="eyebrow mb-2">Archivos del portal</p>
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4"><div><h1 class="h2 fw-bold mb-1">Biblioteca multimedia</h1><p class="text-secondary mb-0">Sube imágenes y documentos PDF para reutilizarlos en el contenido institucional.</p></div><span class="badge rounded-pill text-bg-light">{{ $media->total() }} {{ $media->total() === 1 ? 'archivo' : 'archivos' }}</span></div>
    @if ($errors->has('media'))<div class="alert alert-danger" role="alert">{{ $errors->first('media') }}</div>@endif
    @if ($errors->any() && ! $errors->has('media'))<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
    <div class="admin-tab-layout" data-tab-layout data-tab-query="tab">
        <div class="admin-tabbar-wrap">
            <div class="nav nav-pills admin-tabbar" role="tablist" aria-label="Biblioteca multimedia">
                <button class="nav-link {{ $activeMediaTab === 'upload' ? 'active' : '' }}" id="media-upload-tab" data-bs-toggle="tab" data-bs-target="#media-upload" data-tab-key="upload" type="button" role="tab" aria-controls="media-upload" aria-selected="{{ $activeMediaTab === 'upload' ? 'true' : 'false' }}"><span class="admin-tab-number">1</span> Subir archivo</button>
                <button class="nav-link {{ $activeMediaTab === 'library' ? 'active' : '' }}" id="media-library-tab" data-bs-toggle="tab" data-bs-target="#media-library" data-tab-key="library" type="button" role="tab" aria-controls="media-library" aria-selected="{{ $activeMediaTab === 'library' ? 'true' : 'false' }}"><span class="admin-tab-number">2</span> Biblioteca <span class="admin-tab-count">{{ $media->total() }}</span></button>
            </div>
        </div>
        <div class="tab-content admin-tab-content">
            <section class="tab-pane fade {{ $activeMediaTab === 'upload' ? 'show active' : '' }}" id="media-upload" role="tabpanel" aria-labelledby="media-upload-tab" tabindex="0">
                <form method="POST" action="{{ route('admin.media.store') }}" enctype="multipart/form-data" class="admin-card" data-tabbed-form novalidate>
                    @csrf
                    <input type="hidden" name="active_tab" value="upload" data-active-tab-input>
                    <div class="admin-panel-heading"><h2 class="h5 fw-bold mb-1">Subir un archivo</h2><p class="text-secondary mb-0">Los archivos aparecerán en la pestaña Biblioteca después de cargarlos.</p></div>
                    <div class="row g-3 align-items-end">
                        <div class="col-lg-4"><label class="form-label" for="file">Archivo (JPG, PNG, WebP o PDF, máx. 10 MB)</label><input class="form-control" id="file" name="file" type="file" accept="image/jpeg,image/png,image/webp,application/pdf" required></div>
                        <div class="col-lg-3"><label class="form-label" for="upload_title">Título</label><input class="form-control" id="upload_title" name="title" maxlength="180"></div>
                        <div class="col-lg-3"><label class="form-label" for="alt_text">Texto alternativo</label><input class="form-control" id="alt_text" name="alt_text" maxlength="255"><div class="form-text">Obligatorio para imágenes.</div></div>
                        <div class="col-lg-2"><button class="btn btn-institutional w-100" type="submit">Subir archivo</button></div>
                    </div>
                </form>
            </section>
            <section class="tab-pane fade {{ $activeMediaTab === 'library' ? 'show active' : '' }}" id="media-library" role="tabpanel" aria-labelledby="media-library-tab" tabindex="0">
                <div class="admin-panel-heading"><h2 class="h5 fw-bold mb-1">Archivos disponibles</h2><p class="text-secondary mb-0">Edita los títulos y textos alternativos desde cada tarjeta.</p></div>
                @if ($media->isEmpty())
                    <div class="admin-card text-center py-5"><i class="bi bi-images display-5 text-secondary" aria-hidden="true"></i><p class="text-secondary mt-3 mb-3">Todavía no hay archivos en la biblioteca.</p><button class="btn btn-outline-primary" type="button" data-bs-toggle="tab" data-bs-target="#media-upload">Subir el primer archivo</button></div>
                @else
                    <div class="row g-3">
                        @foreach ($media as $asset)
                            @php($assetPath = $asset->custom_properties['path'] ?? null)
                            <div class="col-sm-6 col-lg-4 col-xxl-3"><article class="media-card h-100">
                                @if (str_starts_with((string) $asset->mime_type, 'image/') && $assetPath)
                                    <img class="media-thumb" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($assetPath) }}" alt="{{ $asset->custom_properties['alt_text'] ?? '' }}" loading="lazy">
                                @else
                                    <div class="media-document"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i><span>Documento PDF</span></div>
                                @endif
                                <div class="p-3"><form method="POST" action="{{ route('admin.media.update', $asset) }}" class="vstack gap-2" data-tabbed-form novalidate>@csrf @method('PUT')<input type="hidden" name="active_tab" value="library" data-active-tab-input><label class="form-label small mb-0" for="title_{{ $asset->id }}">Título</label><input class="form-control form-control-sm" id="title_{{ $asset->id }}" name="title" value="{{ $asset->custom_properties['title'] ?? $asset->name }}" required><label class="form-label small mb-0" for="alt_{{ $asset->id }}">Texto alternativo</label><input class="form-control form-control-sm" id="alt_{{ $asset->id }}" name="alt_text" value="{{ $asset->custom_properties['alt_text'] ?? '' }}"><button class="btn btn-outline-secondary btn-sm" type="submit">Guardar descripción</button></form>
                                    <form method="POST" action="{{ route('admin.media.destroy', $asset) }}" class="mt-2" onsubmit="return confirm('¿Eliminar este archivo de la biblioteca?')">@csrf @method('DELETE')<input type="hidden" name="active_tab" value="library"><button class="btn btn-link btn-sm text-danger p-0" type="submit">Eliminar archivo</button></form></div>
                            </article></div>
                        @endforeach
                    </div>
                    <div class="mt-4">{{ $media->links() }}</div>
                @endif
            </section>
        </div>
    </div>
@endsection
