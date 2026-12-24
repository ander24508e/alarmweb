@extends('layouts.admin')

@section('title', $contentType->label())

@php
    $singular = mb_strtolower($contentType->singularLabel());
    $filterOptions = collect(\App\Http\Controllers\Admin\ContentAdminController::FILTERS)
        ->map(fn ($label, $key) => $label.' ('.($counts[$key] ?? 0).')')->all();
    $sortOptions = collect(\App\Http\Controllers\Admin\ContentAdminController::SORTS)->map(fn ($sort) => $sort[0])->all();
    $activeFilters = ($filters['filter'] !== 'all' ? 1 : 0) + ($filters['periodo'] !== '' ? 1 : 0) + ($filters['orden'] !== 'recientes' ? 1 : 0);
    $createUrl = route('admin.content.create', ['type' => $contentType->value]).($listQuery !== '' ? '?back='.urlencode($listQuery) : '');
@endphp

@section('heading')
    <x-admin.page-header :title="$contentType->label()" :count="$counts['all']" />
@endsection

@section('toolbar')
    <form class="adm-filters" id="admFilterForm" method="GET" action="{{ route('admin.content.index', ['type' => $contentType->value]) }}" role="search" aria-label="Filtrar {{ mb_strtolower($contentType->label()) }}" data-adm-filters data-adm-list-target="#contentList">
        <x-admin.search-field :value="$filters['q']" placeholder="Buscar por título, dirección o categoría…" label="Buscar {{ mb_strtolower($contentType->label()) }}" />
        <noscript><button class="btn btn-light btn-sm" type="submit">Aplicar</button></noscript>
        <div class="adm-toolbar-actions">
            <x-admin.filter-toggle target="admFilters" :active="$activeFilters" />
            @if ($singleOffering)
                @can('content.update')
                <a class="btn btn-light" href="{{ route('admin.content.edit', ['type' => $contentType->value, 'id' => $singleOffering->id]) }}" data-shortcut="create"><i class="bi bi-pencil-square" aria-hidden="true"></i> Editar ficha del programa</a>
                @endcan
            @else
                @can('content.create')
                <a class="btn btn-light" href="{{ $createUrl }}" data-shortcut="create"><i class="bi bi-plus-lg" aria-hidden="true"></i> Crear {{ $singular }} <kbd class="adm-kbd-inline">N</kbd></a>
                @endcan
            @endif
        </div>
    </form>
@endsection

@section('filters')
    <x-admin.filter-drawer id="admFilters" :clear-url="route('admin.content.index', array_filter(['type' => $contentType->value, 'q' => $filters['q']]))" :active="$activeFilters">
        <x-admin.toolbar-select form="admFilterForm" name="filter" label="Estado" :options="$filterOptions" :selected="$filters['filter']" />
        <x-admin.toolbar-select form="admFilterForm" name="periodo" label="Modificación" :options="\App\Http\Controllers\Admin\ContentAdminController::PERIODS" :selected="$filters['periodo']" />
        <x-admin.toolbar-select form="admFilterForm" name="orden" label="Orden" :options="$sortOptions" :selected="$filters['orden']" />
    </x-admin.filter-drawer>
@endsection

@section('content')
    @if ($singleOffering)
        <div class="alert alert-info adm-alert"><i class="bi bi-info-circle" aria-hidden="true"></i> El portal ofrece un solo programa de alarmas comunitarias. Usa <strong>Editar ficha del programa</strong> para actualizarlo.</div>
    @endif

    <div class="adm-split" data-adm-split="content">
        <section class="adm-split-main" id="contentList" aria-label="Listado de {{ mb_strtolower($contentType->label()) }}">
            @include('admin.content.partials.list')
        </section>
        <x-admin.detail-panel id="contentDetail" :title="'Detalle de '.$singular">
            @if ($selected)
                @include('admin.content.partials.detail', ['item' => $selected])
            @else
                <x-admin.empty-state icon="bi-cursor" title="Sin selección">Selecciona un registro del listado para ver su información.</x-admin.empty-state>
            @endif
        </x-admin.detail-panel>
    </div>
@endsection
