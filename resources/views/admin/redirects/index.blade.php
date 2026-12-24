@extends('layouts.admin')

@section('title', 'Enlaces cortos y QR')

@php
    $disk = \Illuminate\Support\Facades\Storage::disk('public');
    $linkData = fn ($link) => [
        'id' => $link->id,
        'slug' => $link->slug,
        'shortUrl' => route('short-redirect', $link->slug),
        'destination' => $link->destination,
        'description' => $link->description ?: '',
        'active' => (bool) $link->is_active,
        'qr' => $link->qr_path ? $disk->url($link->qr_path) : '',
        'edit' => route('admin.redirects.index', ['edit' => $link->id]),
        'destroy' => route('admin.redirects.destroy', $link),
        'updated' => $link->updated_at?->timezone('America/Guayaquil')->format('d/m/Y H:i'),
    ];
    $current = ! $showForm && $selected ? $linkData($selected) : null;
    $hasFilters = $search !== '' || $state !== '';
    $activeFilters = $state !== '' ? 1 : 0;
@endphp

@section('heading')
    <x-admin.page-header title="Enlaces cortos y QR" :count="$total" />
@endsection

@section('toolbar')
    <form class="adm-filters" id="admFilterForm" method="GET" action="{{ route('admin.redirects.index') }}" role="search" aria-label="Filtrar enlaces" data-adm-autosubmit>
        <x-admin.search-field :value="$search" placeholder="Buscar por nombre, destino o descripción…" label="Buscar enlaces" />
        <noscript><button class="btn btn-light btn-sm" type="submit">Aplicar</button></noscript>
        <div class="adm-toolbar-actions">
            <x-admin.filter-toggle target="admFilters" :active="$activeFilters" />
            @can('redirects.create')
            <a class="btn btn-light" href="{{ route('admin.redirects.index', ['nuevo' => 1]) }}" data-shortcut="create"><i class="bi bi-plus-lg" aria-hidden="true"></i> Nuevo enlace <kbd class="adm-kbd-inline">N</kbd></a>
            @endcan
        </div>
    </form>
@endsection

@section('filters')
    <x-admin.filter-drawer id="admFilters" :clear-url="route('admin.redirects.index', array_filter(['q' => $search]))" :active="$activeFilters">
        <x-admin.toolbar-select form="admFilterForm" name="estado" label="Estado" :options="\App\Http\Controllers\Admin\RedirectAdminController::STATES" :selected="$state" />
    </x-admin.filter-drawer>
@endsection

@section('content')
    <div class="adm-split" data-adm-links>
        <section class="adm-split-main" aria-label="Enlaces registrados">
            <div class="adm-list">
                @if ($items->isNotEmpty())
                    <div class="adm-list-head"><span class="adm-list-summary" role="status">{{ $items->firstItem() }}–{{ $items->lastItem() }} de {{ $items->total() }} {{ $items->total() === 1 ? 'enlace' : 'enlaces' }}</span></div>
                    <div class="adm-table-wrap">
                        <table class="table adm-table align-middle">
                            <thead><tr><th scope="col">Ruta pública</th><th scope="col">Destino</th><th scope="col">Estado</th></tr></thead>
                            <tbody>
                                @foreach ($items as $item)
                                    @php($isSelected = ! $showForm && $selected && $selected->id === $item->id || ($editing->exists && $editing->id === $item->id))
                                    <tr @class(['adm-row', 'is-selected' => $isSelected]) data-adm-link='@json($linkData($item))' @can('redirects.update') data-edit-url="{{ route('admin.redirects.index', ['edit' => $item->id]) }}" @endcan @if ($isSelected) aria-current="true" @endif>
                                        <td class="adm-row-main">
                                            <a class="adm-row-link" href="{{ request()->fullUrlWithQuery(['sel' => $item->id, 'edit' => null, 'nuevo' => null]) }}">/r/{{ $item->slug }}</a>
                                            @if ($item->description)<span class="adm-row-sub">{{ $item->description }}</span>@endif
                                        </td>
                                        <td><span class="adm-row-sub adm-row-dest">{{ $item->destination }}</span></td>
                                        <td><x-admin.status-badge :status="$item->is_active ? 'active' : 'paused'" :label="$item->is_active ? 'Activo' : 'Pausado'" /></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if ($items->hasPages())<div class="adm-list-foot">{{ $items->onEachSide(1)->links() }}</div>@endif
                @elseif ($hasFilters)
                    <x-admin.empty-state icon="bi-search" title="Sin resultados">No hay enlaces que coincidan con la búsqueda.
                        <x-slot:actions><a class="btn btn-outline-secondary btn-sm" href="{{ route('admin.redirects.index') }}">Limpiar filtros</a></x-slot:actions>
                    </x-admin.empty-state>
                @else
                    <x-admin.empty-state icon="bi-link-45deg" title="No hay enlaces cortos todavía.">@can('redirects.create') Crea el primero con el formulario. @else Todavía no se ha creado ninguno. @endcan</x-admin.empty-state>
                @endif
            </div>
        </section>

        <x-admin.detail-panel id="linkDetail" :title="$showForm ? ($editing->exists ? 'Editar enlace' : 'Nuevo enlace') : 'Detalle del enlace'" :class="$showForm ? 'show' : ''">
            @if ($showForm)
                <article class="adm-detail-card">
                    <header class="adm-detail-head">
                        <p class="eyebrow mb-1">{{ $editing->exists ? 'Editar enlace' : 'Nuevo enlace' }}</p>
                        <h2 class="adm-detail-title">{{ $editing->exists ? 'Editar enlace corto' : 'Nuevo enlace corto' }}</h2>
                    </header>
                    @if ($errors->any())<div class="alert alert-danger mb-0" role="alert">{{ $errors->first() }}</div>@endif
                    <form method="POST" action="{{ $editing->exists ? route('admin.redirects.update', $editing) : route('admin.redirects.store') }}" enctype="multipart/form-data" class="adm-detail-section vstack gap-3" data-adm-unsaved-guard data-adm-link-form novalidate>
                        @csrf @if ($editing->exists) @method('PUT') @endif
                        <input type="hidden" name="active_tab" value="form">
                        <div>
                            <label class="form-label" for="slug">Nombre corto <span class="text-danger" aria-hidden="true">*</span></label>
                            <div class="input-group"><span class="input-group-text">/r/</span><input class="form-control" id="slug" name="slug" value="{{ old('slug', $editing->slug) }}" pattern="[A-Za-z0-9_-]+" maxlength="100" required data-adm-link-slug></div>
                            <div class="form-text">Ruta pública: <code data-adm-link-preview>{{ url('/r/'.(old('slug', $editing->slug) ?: 'este-nombre')) }}</code></div>
                        </div>
                        <div><label class="form-label" for="destination">Destino relativo o HTTPS <span class="text-danger" aria-hidden="true">*</span></label><input class="form-control" id="destination" name="destination" value="{{ old('destination', $editing->destination) }}" maxlength="2048" required placeholder="/capacitaciones o https://sitio.gob.ec"><div class="form-text">No se aceptan destinos HTTP, rutas administrativas ni enlaces recursivos.</div></div>
                        <div><label class="form-label" for="description">Descripción para administración</label><input class="form-control" id="description" name="description" value="{{ old('description', $editing->description) }}" maxlength="180"></div>
                        <div><label class="form-label" for="qr_file">Código QR propio en PNG (opcional)</label><input class="form-control" id="qr_file" name="qr_file" type="file" accept="image/png"><div class="form-text">Si no subes uno, el panel genera el QR automáticamente.</div></div>
                        @if ($editing->qr_path)<img class="adm-qr-uploaded" src="{{ $disk->url($editing->qr_path) }}" alt="Código QR cargado para {{ $editing->slug }}" width="120" height="120">@endif
                        <div><input type="hidden" name="is_active" value="0"><div class="form-check form-switch"><input class="form-check-input" id="is_active" name="is_active" type="checkbox" value="1" @checked(old('is_active', $editing->is_active))><label class="form-check-label" for="is_active">Enlace activo</label></div></div>
                        <x-admin.form-actions class="mt-0">
                            <a class="btn btn-outline-secondary" href="{{ route('admin.redirects.index', $editing->exists ? ['sel' => $editing->id] : []) }}">Cancelar</a>
                            <button class="btn btn-institutional" type="submit">{{ $editing->exists ? 'Guardar cambios' : 'Crear enlace' }}</button>
                        </x-admin.form-actions>
                    </form>
                </article>
            @elseif ($current)
                <article class="adm-detail-card" data-adm-link-panel>
                    <header class="adm-detail-head">
                        <p class="eyebrow mb-1">Enlace corto</p>
                        <h2 class="adm-detail-title" data-field="slug">/r/{{ $current['slug'] }}</h2>
                        <span data-field="status"><x-admin.status-badge :status="$current['active'] ? 'active' : 'paused'" :label="$current['active'] ? 'Activo' : 'Pausado'" /></span>
                    </header>
                    <section class="adm-detail-section adm-qr">
                        <div class="adm-qr-code"><canvas width="220" height="220" data-adm-qr aria-label="Código QR del enlace" role="img"></canvas></div>
                        <div class="adm-qr-info">
                            <p class="mb-2 small text-secondary">El QR dirige a la ruta corta, así puedes cambiar el destino sin reimprimir.</p>
                            <div class="adm-copy-row mb-2"><code data-field="short">{{ $current['shortUrl'] }}</code></div>
                            <div class="d-flex flex-wrap gap-2">
                                <button class="btn btn-institutional btn-sm" type="button" data-adm-copy data-adm-copy-value="{{ $current['shortUrl'] }}" data-field="copy"><i class="bi bi-clipboard" aria-hidden="true"></i> Copiar enlace</button>
                                <button class="btn btn-outline-secondary btn-sm" type="button" data-adm-qr-download><i class="bi bi-download" aria-hidden="true"></i> Descargar QR</button>
                                <a class="btn btn-outline-secondary btn-sm" href="{{ $current['qr'] }}" target="_blank" rel="noopener noreferrer" data-field="qr-uploaded" @unless ($current['qr']) hidden @endunless><i class="bi bi-image" aria-hidden="true"></i> QR cargado</a>
                            </div>
                        </div>
                    </section>
                    <section class="adm-detail-section">
                        <h3>Datos</h3>
                        <dl class="adm-dl">
                            <div class="is-wide"><dt>Destino</dt><dd data-field="destination">{{ $current['destination'] }}</dd></div>
                            <div class="is-wide"><dt>Descripción</dt><dd data-field="description">{{ $current['description'] ?: '—' }}</dd></div>
                            <div><dt>Actualizado</dt><dd data-field="updated">{{ $current['updated'] }}</dd></div>
                        </dl>
                    </section>
                    <footer class="adm-detail-actions">
                        @can('redirects.update')
                        <a class="btn btn-institutional" href="{{ $current['edit'] }}" data-field="edit"><i class="bi bi-pencil-square" aria-hidden="true"></i> Editar</a>
                        @endcan
                        <a class="btn btn-outline-secondary" href="{{ $current['shortUrl'] }}" target="_blank" rel="noopener noreferrer" data-field="open"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> Probar enlace</a>
                        @can('redirects.delete')
                        <form method="POST" action="{{ $current['destroy'] }}" class="ms-auto" data-field="destroy-form" data-confirm="El enlace dejará de funcionar y los QR impresos que apunten a él mostrarán un error." data-confirm-title="¿Eliminar este enlace?" data-confirm-button="Eliminar enlace">
                            @csrf @method('DELETE')
                            <input type="hidden" name="active_tab" value="links">
                            <button class="btn btn-outline-danger" type="submit"><i class="bi bi-trash3" aria-hidden="true"></i> Eliminar</button>
                        </form>
                        @endcan
                    </footer>
                </article>
            @else
                <x-admin.empty-state icon="bi-cursor" title="Sin selección">Selecciona un enlace para ver su QR.</x-admin.empty-state>
            @endif
        </x-admin.detail-panel>
    </div>
@endsection
