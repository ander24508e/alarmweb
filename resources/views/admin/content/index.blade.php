@extends('layouts.admin')

@section('title', $contentType->label())

@section('content')
    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-3 mb-4">
        <div><p class="eyebrow mb-2">Administración de contenido</p><h1 class="h2 fw-bold mb-1">{{ $contentType->label() }}</h1><p class="text-secondary mb-0">Guarda borradores y publica solo información validada.</p></div>
        <a class="btn btn-institutional" href="{{ route('admin.content.create', ['type' => $contentType->value]) }}"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Crear {{ strtolower($contentType->singularLabel()) }}</a>
    </div>
    <div class="d-flex flex-wrap gap-2 mb-3" aria-label="Filtrar contenido">
        @foreach (['all' => 'Activos', 'published' => 'Publicados', 'draft' => 'Borradores', 'deleted' => 'Papelera'] as $key => $label)
            <a class="btn btn-sm {{ $filter === $key ? 'btn-institutional' : 'btn-outline-secondary' }}" href="{{ route('admin.content.index', ['type' => $contentType->value, 'filter' => $key]) }}">{{ $label }}</a>
        @endforeach
    </div>
    <div class="admin-card">
        @if ($items->isNotEmpty())
            <div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th scope="col">Título</th><th scope="col">Estado</th><th scope="col">Actualizado</th><th scope="col" class="text-end">Acciones</th></tr></thead><tbody>
                @foreach ($items as $item)
                    <tr>
                        <th scope="row"><span class="fw-semibold">{{ $item->title }}</span><span class="d-block small text-secondary">/{{ $item->slug }}</span></th>
                        <td>@if ($item->trashed())<span class="badge text-bg-danger">En papelera</span>@else<span class="badge text-bg-{{ $item->status === 'published' ? 'success' : 'secondary' }}">{{ $contentType->statuses()[$item->status] ?? $item->status }}</span>@endif @if ($item->is_demo)<span class="badge text-bg-warning">Demo</span>@endif</td>
                        <td class="small text-secondary">{{ $item->updated_at->timezone('America/Guayaquil')->format('d/m/Y H:i') }}</td>
                        <td class="text-end text-nowrap">
                            @if ($item->trashed())
                                <form method="POST" action="{{ route('admin.content.restore', ['type' => $contentType->value, 'id' => $item->id]) }}" class="d-inline">@csrf @method('PUT')<button class="btn btn-sm btn-outline-success">Restaurar</button></form>
                            @else
                                <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.content.edit', ['type' => $contentType->value, 'id' => $item->id]) }}">Editar</a>
                                <form method="POST" action="{{ route('admin.content.destroy', ['type' => $contentType->value, 'id' => $item->id]) }}" class="d-inline" onsubmit="return confirm('¿Enviar este elemento a la papelera?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Eliminar</button></form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody></table></div>
            <div class="mt-3">{{ $items->links() }}</div>
        @else
            <div class="empty-content"><i class="bi bi-inbox" aria-hidden="true"></i><p>No hay contenido en esta vista.</p><a href="{{ route('admin.content.create', ['type' => $contentType->value]) }}">Crear el primer elemento</a></div>
        @endif
    </div>
@endsection
