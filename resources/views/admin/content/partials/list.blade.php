{{-- Listado de contenido. Se reemplaza completo en la búsqueda dinámica (cabecera X-Admin-Partial: list). --}}
@php
    $hasFilters = $filters['q'] !== '' || $filters['periodo'] !== '' || $filters['filter'] !== 'all';
    $sortLink = fn (string $asc, string $desc) => request()->fullUrlWithQuery([
        'orden' => $filters['orden'] === $asc ? $desc : $asc,
        'page' => null,
    ]);
    $sortIcon = fn (string $asc, string $desc) => match ($filters['orden']) {
        $asc => 'bi-sort-up',
        $desc => 'bi-sort-down',
        default => 'bi-arrow-down-up opacity-50',
    };
    $sortState = fn (string $asc, string $desc) => match ($filters['orden']) {
        $asc => 'ascending',
        $desc => 'descending',
        default => 'none',
    };
@endphp
<div class="adm-list" data-adm-list data-url="{{ request()->fullUrlWithQuery(['sel' => null]) }}">
    <div class="adm-list-head">
        <span class="adm-list-summary" role="status">
            @if ($items->total() > 0)
                {{ $items->firstItem() }}–{{ $items->lastItem() }} de {{ $items->total() }} {{ $items->total() === 1 ? 'registro' : 'registros' }}
            @else
                Sin registros
            @endif
            @if ($filters['q'] !== '') para «{{ $filters['q'] }}» @endif
        </span>
        <button class="adm-icon-btn adm-icon-btn-sm" type="button" data-adm-split-toggle aria-pressed="false" title="Ampliar la tabla (ocultar el detalle)">
            <i class="bi bi-arrows-angle-expand" aria-hidden="true"></i><span class="visually-hidden">Ampliar la tabla</span>
        </button>
    </div>

    @if ($items->isNotEmpty())
        <div class="adm-table-wrap">
            <table class="table adm-table align-middle">
                <thead>
                    <tr>
                        <th scope="col" aria-sort="{{ $sortState('titulo', 'titulo-desc') }}"><a class="adm-sort" href="{{ $sortLink('titulo', 'titulo-desc') }}" data-adm-list-link>Título <i class="bi {{ $sortIcon('titulo', 'titulo-desc') }}" aria-hidden="true"></i></a></th>
                        <th scope="col">Estado</th>
                        <th scope="col" class="text-end" aria-sort="{{ $sortState('antiguos', 'recientes') }}"><a class="adm-sort" href="{{ $sortLink('recientes', 'antiguos') }}" data-adm-list-link>Actualizado <i class="bi {{ $sortIcon('antiguos', 'recientes') }}" aria-hidden="true"></i></a></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($items as $item)
                        @php
                            $rowQuery = ltrim($listQuery.'&sel='.$item->id, '&');
                            $isSelected = $selected && $selected->id === $item->id;
                        @endphp
                        <tr @class(['adm-row', 'is-selected' => $isSelected, 'is-trashed' => $item->trashed()])
                            data-adm-row="{{ $item->id }}"
                            data-detail-url="{{ route('admin.content.show', ['type' => $contentType->value, 'id' => $item->id]) }}?{{ $rowQuery }}"
                            @if (! $item->trashed() && auth()->user()->can('content.update')) data-edit-url="{{ route('admin.content.edit', ['type' => $contentType->value, 'id' => $item->id]) }}?back={{ urlencode($rowQuery) }}" @endif
                            @if ($isSelected) aria-current="true" @endif>
                            <td class="adm-row-main">
                                <a class="adm-row-link" href="{{ request()->fullUrlWithQuery(['sel' => $item->id]) }}">{{ $item->title }}</a>
                                <span class="adm-row-sub">/{{ $item->slug }}@if ($item->category) · {{ $item->category }}@endif</span>
                            </td>
                            <td><x-admin.status-badge :status="$item->status" :label="$contentType->statuses()[$item->status] ?? $item->status" :trashed="$item->trashed()" :demo="$item->is_demo" /></td>
                            <td class="text-end text-nowrap adm-row-date">
                                <time datetime="{{ $item->updated_at->toIso8601String() }}" title="{{ $item->updated_at->timezone('America/Guayaquil')->format('d/m/Y H:i') }}">{{ $item->updated_at->timezone('America/Guayaquil')->format('d/m/Y') }}</time>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($items->hasPages())
            <div class="adm-list-foot" data-adm-pagination>{{ $items->onEachSide(1)->links() }}</div>
        @endif
        <p class="adm-list-hint d-none d-lg-block"><kbd>↑</kbd> <kbd>↓</kbd> para moverte · @can('content.update')<kbd>Enter</kbd> para editar · @endcan<kbd>/</kbd> para buscar</p>
    @elseif ($hasFilters)
        <x-admin.empty-state icon="bi-search" title="Sin resultados">
            No hay registros que coincidan con los filtros aplicados.
            <x-slot:actions><a class="btn btn-outline-secondary btn-sm" href="{{ route('admin.content.index', ['type' => $contentType->value]) }}" data-adm-list-link>Limpiar filtros</a></x-slot:actions>
        </x-admin.empty-state>
    @else
        <x-admin.empty-state icon="bi-inbox" title="No hay contenido en esta vista.">
            Todavía no se ha creado ningún registro.
            @if (! $singleOffering && auth()->user()->can('content.create'))
                <x-slot:actions><a class="btn btn-institutional btn-sm" href="{{ route('admin.content.create', ['type' => $contentType->value]) }}">Crear el primer elemento</a></x-slot:actions>
            @endif
        </x-admin.empty-state>
    @endif
</div>
