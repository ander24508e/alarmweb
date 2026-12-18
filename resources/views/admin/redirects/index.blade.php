@extends('layouts.admin')

@section('title', 'Enlaces cortos y QR')

@section('content')
    @php
        $activeRedirectTab = session('active_redirect_tab') ?? old('active_tab');
        if (! in_array($activeRedirectTab, ['form', 'links'], true)) {
            $activeRedirectTab = $editing->exists || $errors->any() || request('tab') !== 'links' ? 'form' : 'links';
        }
    @endphp
    <div class="mb-4"><p class="eyebrow mb-2">Difusión</p><h1 class="h2 fw-bold mb-1">Enlaces cortos y QR</h1><p class="text-secondary mb-0">Crea rutas fáciles de compartir y adjunta códigos QR institucionales en PNG.</p></div>
    <div class="admin-tab-layout" data-tab-layout data-tab-query="tab">
        <div class="admin-tabbar-wrap">
            <div class="nav nav-pills admin-tabbar" role="tablist" aria-label="Administración de enlaces cortos">
                <button class="nav-link {{ $activeRedirectTab === 'form' ? 'active' : '' }}" id="redirect-form-tab" data-bs-toggle="tab" data-bs-target="#redirect-form" data-tab-key="form" type="button" role="tab" aria-controls="redirect-form" aria-selected="{{ $activeRedirectTab === 'form' ? 'true' : 'false' }}"><span class="admin-tab-number">1</span> {{ $editing->exists ? 'Editar enlace' : 'Crear enlace' }}</button>
                <button class="nav-link {{ $activeRedirectTab === 'links' ? 'active' : '' }}" id="redirect-list-tab" data-bs-toggle="tab" data-bs-target="#redirect-list" data-tab-key="links" type="button" role="tab" aria-controls="redirect-list" aria-selected="{{ $activeRedirectTab === 'links' ? 'true' : 'false' }}"><span class="admin-tab-number">2</span> Enlaces existentes <span class="admin-tab-count">{{ $items->total() }}</span></button>
            </div>
        </div>
        <div class="tab-content admin-tab-content">
            <section class="tab-pane fade {{ $activeRedirectTab === 'form' ? 'show active' : '' }}" id="redirect-form" role="tabpanel" aria-labelledby="redirect-form-tab" tabindex="0">
                <div class="admin-card">
                    <div class="admin-panel-heading"><h2 class="h5 fw-bold mb-1">{{ $editing->exists ? 'Editar enlace corto' : 'Nuevo enlace corto' }}</h2><p class="text-secondary mb-0">Configura la ruta pública, su destino y el QR opcional.</p></div>
                    <form method="POST" action="{{ $editing->exists ? route('admin.redirects.update', $editing) : route('admin.redirects.store') }}" enctype="multipart/form-data" class="row g-3" data-tabbed-form novalidate>
                        @csrf @if ($editing->exists) @method('PUT') @endif
                        <input type="hidden" name="active_tab" value="form" data-active-tab-input>
                        @if ($errors->any())<div class="col-12"><div class="alert alert-danger" role="alert">{{ $errors->first() }}</div></div>@endif
                        <div class="col-md-4"><label class="form-label" for="slug">Nombre corto</label><input class="form-control" id="slug" name="slug" value="{{ old('slug', $editing->slug) }}" pattern="[A-Za-z0-9_-]+" maxlength="100" required><div class="form-text">La ruta pública será /r/este-nombre.</div></div>
                        <div class="col-md-8"><label class="form-label" for="destination">Destino relativo o HTTPS</label><input class="form-control" id="destination" name="destination" value="{{ old('destination', $editing->destination) }}" maxlength="2048" required placeholder="/capacitaciones o https://sitio.gob.ec"><div class="form-text">No se aceptan destinos HTTP, rutas administrativas o enlaces recursivos.</div></div>
                        <div class="col-md-6"><label class="form-label" for="description">Descripción para administración</label><input class="form-control" id="description" name="description" value="{{ old('description', $editing->description) }}" maxlength="180"></div>
                        <div class="col-md-6"><label class="form-label" for="qr_file">Código QR PNG (opcional)</label><input class="form-control" id="qr_file" name="qr_file" type="file" accept="image/png"><div class="form-text">Hasta 2 MB. El QR debe apuntar a la ruta corta que aparece en la tabla.</div></div>
                        @if ($editing->qr_path)<div class="col-12"><img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($editing->qr_path) }}" alt="Código QR para {{ $editing->slug }}" width="120" height="120"><p class="small text-secondary mt-1 mb-0">QR cargado. Sube otro archivo PNG para reemplazarlo.</p></div>@endif
                        <div class="col-12"><input type="hidden" name="is_active" value="0"><div class="form-check form-switch"><input class="form-check-input" id="is_active" name="is_active" type="checkbox" value="1" @checked(old('is_active', $editing->is_active))><label class="form-check-label" for="is_active">Enlace activo</label></div></div>
                        <div class="col-12 admin-form-actions d-flex flex-wrap justify-content-end gap-2"><button class="btn btn-institutional" type="submit">{{ $editing->exists ? 'Guardar cambios' : 'Crear enlace' }}</button>@if ($editing->exists)<a class="btn btn-outline-secondary" href="{{ route('admin.redirects.index') }}">Cancelar edición</a>@endif</div>
                    </form>
                </div>
            </section>
            <section class="tab-pane fade {{ $activeRedirectTab === 'links' ? 'show active' : '' }}" id="redirect-list" role="tabpanel" aria-labelledby="redirect-list-tab" tabindex="0">
                <section class="admin-card">
                    <div class="admin-panel-heading"><h2 class="h5 fw-bold mb-1">Enlaces existentes</h2><p class="text-secondary mb-0">{{ $items->total() }} {{ $items->total() === 1 ? 'enlace registrado' : 'enlaces registrados' }}</p></div>
                    @if ($items->isNotEmpty())
                        <div class="table-responsive"><table class="table align-middle"><thead><tr><th scope="col">Ruta pública</th><th scope="col">Destino</th><th scope="col">QR</th><th scope="col">Estado</th><th scope="col" class="text-end">Acciones</th></tr></thead><tbody>
                            @foreach ($items as $item)
                                <tr><th scope="row"><a href="{{ route('short-redirect', $item->slug) }}" target="_blank" rel="noopener noreferrer">{{ route('short-redirect', $item->slug) }}</a><span class="d-block small text-secondary">{{ $item->description }}</span></th><td class="text-break">{{ $item->destination }}</td><td>@if ($item->qr_path)<a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($item->qr_path) }}" target="_blank" rel="noopener noreferrer">Ver QR</a>@else<span class="text-secondary">Sin QR</span>@endif</td><td><span class="badge text-bg-{{ $item->is_active ? 'success' : 'secondary' }}">{{ $item->is_active ? 'Activo' : 'Pausado' }}</span></td><td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.redirects.index', ['edit' => $item->id, 'tab' => 'form']) }}">Editar</a><form method="POST" action="{{ route('admin.redirects.destroy', $item) }}" class="d-inline" onsubmit="return confirm('¿Eliminar este enlace?')">@csrf @method('DELETE')<input type="hidden" name="active_tab" value="links"><button class="btn btn-sm btn-outline-danger">Eliminar</button></form></td></tr>
                            @endforeach
                        </tbody></table></div><div>{{ $items->links() }}</div>
                    @else
                        <div class="empty-content"><i class="bi bi-link-45deg" aria-hidden="true"></i><p>No hay enlaces cortos todavía.</p><button class="btn btn-outline-primary" type="button" data-bs-toggle="tab" data-bs-target="#redirect-form">Crear el primero</button></div>
                    @endif
                </section>
            </section>
        </div>
    </div>
@endsection
