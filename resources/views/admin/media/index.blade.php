@extends('layouts.admin')

@section('title', 'Biblioteca multimedia')

@php
    $disk = \Illuminate\Support\Facades\Storage::disk('public');
    $tz = 'America/Guayaquil';
    $assetData = function ($asset) use ($disk, $tz) {
        $path = $asset->custom_properties['path'] ?? null;

        return [
            'id' => $asset->id,
            'title' => $asset->custom_properties['title'] ?? $asset->name,
            'alt' => $asset->custom_properties['alt_text'] ?? '',
            'url' => $path ? $disk->url($path) : '',
            'isImage' => str_starts_with((string) $asset->mime_type, 'image/'),
            'mime' => $asset->mime_type === 'application/pdf' ? 'Documento PDF' : strtoupper(str_replace('image/', '', (string) $asset->mime_type)),
            'size' => \Illuminate\Support\Number::fileSize((int) $asset->size, precision: 1),
            'date' => $asset->created_at?->timezone($tz)->format('d/m/Y H:i'),
            'fileName' => $asset->file_name,
            'update' => route('admin.media.update', $asset),
            'destroy' => route('admin.media.destroy', $asset),
        ];
    };
    $current = $selected ? $assetData($selected) : null;
    $hasFilters = $search !== '' || $kind !== '';
    $activeFilters = $kind !== '' ? 1 : 0;
@endphp

@section('heading')
    <x-admin.page-header title="Biblioteca multimedia" :count="$total" />
@endsection

@section('toolbar')
    <form class="adm-filters" id="admFilterForm" method="GET" action="{{ route('admin.media.index') }}" role="search" aria-label="Filtrar archivos" data-adm-autosubmit>
        <x-admin.search-field :value="$search" placeholder="Buscar por nombre de archivo…" label="Buscar archivos" />
        <noscript><button class="btn btn-light btn-sm" type="submit">Aplicar</button></noscript>
        <div class="adm-toolbar-actions">
            <div class="adm-view-toggle" role="group" aria-label="Vista">
                <button type="button" class="active" data-adm-media-view="grid" aria-pressed="true" title="Cuadrícula"><i class="bi bi-grid-3x3-gap" aria-hidden="true"></i><span class="visually-hidden">Cuadrícula</span></button>
                <button type="button" data-adm-media-view="list" aria-pressed="false" title="Lista"><i class="bi bi-list-ul" aria-hidden="true"></i><span class="visually-hidden">Lista</span></button>
            </div>
            <x-admin.filter-toggle target="admFilters" :active="$activeFilters" />
            @can('media.create')
            <button class="btn btn-light" type="button" data-bs-toggle="modal" data-bs-target="#mediaUpload" data-shortcut="create"><i class="bi bi-cloud-arrow-up" aria-hidden="true"></i> Subir archivo <kbd class="adm-kbd-inline">N</kbd></button>
            @endcan
        </div>
    </form>
@endsection

@section('filters')
    <x-admin.filter-drawer id="admFilters" :clear-url="route('admin.media.index', array_filter(['q' => $search]))" :active="$activeFilters">
        <x-admin.toolbar-select form="admFilterForm" name="tipo" label="Tipo" :options="\App\Http\Controllers\Admin\MediaController::KINDS" :selected="$kind" />
    </x-admin.filter-drawer>
@endsection

@section('content')
    @if ($errors->has('media'))
        <div class="alert alert-danger adm-alert" role="alert"><i class="bi bi-shield-exclamation" aria-hidden="true"></i> {{ $errors->first('media') }}</div>
    @elseif ($errors->any())
        <div class="alert alert-danger adm-alert" role="alert"><i class="bi bi-exclamation-octagon" aria-hidden="true"></i> {{ $errors->first() }}</div>
    @endif

    <div class="adm-split adm-split-media" data-adm-media>
        <section class="adm-split-main" aria-label="Archivos">
            @if ($media->isNotEmpty())
                <div class="adm-list">
                    <div class="adm-list-head">
                        <span class="adm-list-summary" role="status">{{ $media->firstItem() }}–{{ $media->lastItem() }} de {{ $media->total() }} {{ $media->total() === 1 ? 'archivo' : 'archivos' }}</span>
                    </div>
                    <ul class="adm-media-grid" data-adm-media-list>
                        @foreach ($media as $asset)
                            @php($data = $assetData($asset))
                            <li>
                                <a @class(['adm-media-item', 'is-selected' => $selected && $selected->id === $asset->id]) href="{{ request()->fullUrlWithQuery(['sel' => $asset->id]) }}" data-adm-media-item='@json($data)' @if ($selected && $selected->id === $asset->id) aria-current="true" @endif>
                                    <span class="adm-media-thumb">
                                        @if ($data['isImage'] && $data['url'])
                                            <img src="{{ $data['url'] }}" alt="" loading="lazy">
                                        @else
                                            <i class="bi bi-file-earmark-pdf" aria-hidden="true"></i>
                                        @endif
                                    </span>
                                    <span class="adm-media-meta">
                                        <strong>{{ $data['title'] }}</strong>
                                        <span>{{ $data['mime'] }} · {{ $data['size'] }}</span>
                                    </span>
                                    <span class="adm-media-date">{{ $data['date'] }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                    @if ($media->hasPages())<div class="adm-list-foot">{{ $media->onEachSide(1)->links() }}</div>@endif
                </div>
            @elseif ($hasFilters)
                <div class="adm-list">
                    <x-admin.empty-state icon="bi-search" title="Sin resultados">No hay archivos que coincidan con la búsqueda.
                        <x-slot:actions><a class="btn btn-outline-secondary btn-sm" href="{{ route('admin.media.index') }}">Limpiar filtros</a></x-slot:actions>
                    </x-admin.empty-state>
                </div>
            @else
                <div class="adm-list">
                    <x-admin.empty-state icon="bi-images" title="Todavía no hay archivos en la biblioteca.">Sube imágenes JPG, PNG o WebP y documentos PDF.
                        @can('media.create')
                        <x-slot:actions><button class="btn btn-institutional btn-sm" type="button" data-bs-toggle="modal" data-bs-target="#mediaUpload">Subir el primer archivo</button></x-slot:actions>
                        @endcan
                    </x-admin.empty-state>
                </div>
            @endif
        </section>

        <x-admin.detail-panel id="mediaDetail" title="Propiedades del archivo">
            @if ($current)
                <article class="adm-detail-card" data-adm-media-panel>
                    <header class="adm-detail-head">
                        <p class="eyebrow mb-1" data-field="mime">{{ $current['mime'] }}</p>
                        <h2 class="adm-detail-title" data-field="title-text">{{ $current['title'] }}</h2>
                    </header>
                    <a class="adm-detail-media is-large" href="{{ $current['url'] }}" target="_blank" rel="noopener noreferrer" data-field="preview" title="Abrir en una pestaña nueva">
                        @if ($current['isImage'])
                            <img src="{{ $current['url'] }}" alt="{{ $current['alt'] }}">
                        @else
                            <span class="adm-detail-pdf"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> Abrir documento PDF</span>
                        @endif
                    </a>
                    <section class="adm-detail-section">
                        <h3>Información</h3>
                        <dl class="adm-dl">
                            <div><dt>Tamaño</dt><dd data-field="size">{{ $current['size'] }}</dd></div>
                            <div><dt>Subido</dt><dd data-field="date">{{ $current['date'] }}</dd></div>
                            <div class="is-wide"><dt>Dirección del archivo</dt><dd class="adm-copy-row"><code data-field="url">{{ $current['url'] }}</code><button class="adm-icon-btn adm-icon-btn-sm" type="button" data-adm-copy="url" title="Copiar dirección"><i class="bi bi-clipboard" aria-hidden="true"></i><span class="visually-hidden">Copiar dirección</span></button></dd></div>
                        </dl>
                    </section>
                    <form method="POST" action="{{ $current['update'] }}" class="adm-detail-section vstack gap-2" data-field="update-form" data-adm-unsaved-guard>
                        @csrf @method('PUT')
                        <h3>Descripción</h3>
                        <fieldset class="vstack gap-2" @cannot('media.update') disabled @endcannot>
                        <div><label class="form-label" for="media_title">Título</label><input class="form-control" id="media_title" name="title" value="{{ old('title', $current['title']) }}" maxlength="180" required data-field="title"></div>
                        <div data-field="alt-group" @unless ($current['isImage']) hidden @endunless><label class="form-label" for="media_alt">Texto alternativo</label><input class="form-control" id="media_alt" name="alt_text" value="{{ old('alt_text', $current['alt']) }}" maxlength="255" data-field="alt"><div class="form-text">Describe la imagen para personas que usan lectores de pantalla.</div></div>
                        </fieldset>
                        @can('media.update')
                        <div class="d-flex flex-wrap align-items-center gap-2 pt-1">
                            <span class="adm-unsaved-hint me-auto" data-adm-unsaved-hint hidden><i class="bi bi-circle-fill" aria-hidden="true"></i> Cambios sin guardar</span>
                            <button class="btn btn-institutional ms-auto" type="submit"><i class="bi bi-check2" aria-hidden="true"></i> Guardar descripción</button>
                        </div>
                        @endcan
                    </form>
                    <footer class="adm-detail-actions">
                        <a class="btn btn-outline-secondary" href="{{ $current['url'] }}" download data-field="download"><i class="bi bi-download" aria-hidden="true"></i> Descargar</a>
                        @can('media.delete')
                        <form method="POST" action="{{ $current['destroy'] }}" class="ms-auto" data-field="destroy-form" data-confirm="El archivo se eliminará de la biblioteca. Si está en uso, el sistema no permitirá eliminarlo." data-confirm-title="¿Eliminar este archivo?" data-confirm-button="Eliminar archivo">
                            @csrf @method('DELETE')
                            <input type="hidden" name="active_tab" value="library">
                            <button class="btn btn-outline-danger" type="submit"><i class="bi bi-trash3" aria-hidden="true"></i> Eliminar archivo</button>
                        </form>
                        @endcan
                    </footer>
                </article>
            @else
                <x-admin.empty-state icon="bi-cursor" title="Sin selección">Selecciona un archivo para ver sus propiedades.</x-admin.empty-state>
            @endif
        </x-admin.detail-panel>
    </div>

    @can('media.create')
    {{-- Carga de archivos: arrastrar y soltar con barra de progreso (también funciona sin JavaScript). --}}
    <div class="modal fade" id="mediaUpload" tabindex="-1" aria-labelledby="mediaUploadTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content adm-upload" method="POST" action="{{ route('admin.media.store') }}" enctype="multipart/form-data" data-adm-upload novalidate>
                @csrf
                <input type="hidden" name="active_tab" value="upload">
                <div class="modal-header">
                    <h2 class="modal-title h6 mb-0" id="mediaUploadTitle"><i class="bi bi-cloud-arrow-up me-1" aria-hidden="true"></i> Subir archivo</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body vstack gap-3">
                    <label class="adm-dropzone" for="file" data-adm-dropzone>
                        <i class="bi bi-cloud-arrow-up" aria-hidden="true"></i>
                        <strong data-adm-dropzone-text>Arrastra un archivo aquí o haz clic para elegirlo</strong>
                        <span>JPG, PNG, WebP o PDF · máximo 10 MB</span>
                        <input class="visually-hidden" id="file" name="file" type="file" accept="image/jpeg,image/png,image/webp,application/pdf" required>
                    </label>
                    <div><label class="form-label" for="upload_title">Título</label><input class="form-control" id="upload_title" name="title" maxlength="180" placeholder="Se usa el nombre del archivo si lo dejas vacío"></div>
                    <div><label class="form-label" for="alt_text">Texto alternativo</label><input class="form-control" id="alt_text" name="alt_text" maxlength="255"><div class="form-text">Obligatorio para imágenes.</div></div>
                    <div class="adm-progress" data-adm-upload-progress hidden>
                        <div class="progress" role="progressbar" aria-label="Progreso de carga" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"><div class="progress-bar" style="width: 0%"></div></div>
                        <span data-adm-upload-status>Preparando…</span>
                    </div>
                    <div class="alert alert-danger mb-0" role="alert" data-adm-upload-error hidden></div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancelar</button>
                    <button class="btn btn-institutional" type="submit" data-adm-upload-submit><i class="bi bi-upload" aria-hidden="true"></i> Subir archivo</button>
                </div>
            </form>
        </div>
    </div>
    @endcan
@endsection
