@extends('layouts.admin')

@section('title', 'Soporte')

@use('App\Models\SupportMessage')

@php
    $tz = 'America/Guayaquil';
    $hasFilters = $search !== '' || $state !== '' || $subject !== '';
    $activeFilters = ($state !== '' ? 1 : 0) + ($subject !== '' ? 1 : 0);
    $subjectOptions = ['' => 'Todos'] + SupportMessage::SUBJECTS;
    $keep = array_filter(['q' => $search, 'estado' => $state, 'asunto' => $subject]);
@endphp

@section('heading')
    <x-admin.page-header title="Soporte" :count="$total" />
@endsection

@section('toolbar')
    <form class="adm-filters" id="admFilterForm" method="GET" action="{{ route('admin.support.index') }}" role="search" aria-label="Filtrar mensajes" data-adm-autosubmit>
        <x-admin.search-field :value="$search" placeholder="Buscar por nombre, correo o mensaje…" label="Buscar mensajes" />
        <noscript><button class="btn btn-light btn-sm" type="submit">Aplicar</button></noscript>
        <div class="adm-toolbar-actions">
            <x-admin.filter-toggle target="admFilters" :active="$activeFilters" />
            <a class="btn btn-light" href="{{ route('support.show') }}" target="_blank" rel="noopener noreferrer"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> Ver formulario</a>
        </div>
    </form>
@endsection

@section('filters')
    <x-admin.filter-drawer id="admFilters" :clear-url="route('admin.support.index', array_filter(['q' => $search]))" :active="$activeFilters">
        <x-admin.toolbar-select form="admFilterForm" name="estado" label="Estado" :options="\App\Http\Controllers\Admin\SupportAdminController::STATES" :selected="$state" />
        <x-admin.toolbar-select form="admFilterForm" name="asunto" label="Asunto" :options="$subjectOptions" :selected="$subject" />
    </x-admin.filter-drawer>
@endsection

@section('content')
    <div class="adm-split">
        <section class="adm-split-main" aria-label="Mensajes de soporte">
            <div class="adm-list">
                @if ($items->isNotEmpty())
                    <div class="adm-list-head"><span class="adm-list-summary" role="status">{{ $items->firstItem() }}–{{ $items->lastItem() }} de {{ $items->total() }} {{ $items->total() === 1 ? 'mensaje' : 'mensajes' }}</span></div>
                    <div class="adm-table-wrap">
                        <table class="table adm-table align-middle">
                            <thead><tr><th scope="col">Remitente</th><th scope="col">Asunto</th><th scope="col">Recibido</th><th scope="col">Estado</th></tr></thead>
                            <tbody>
                                @foreach ($items as $item)
                                    @php($isSelected = $selected && $selected->id === $item->id)
                                    <tr @class(['adm-row', 'is-selected' => $isSelected, 'is-unread' => $item->isNew()]) @if ($isSelected) aria-current="true" @endif>
                                        <td class="adm-row-main">
                                            <a class="adm-row-link" href="{{ request()->fullUrlWithQuery(['sel' => $item->id]) }}">{{ $item->name }}@if ($item->isNew())<span class="visually-hidden"> (nuevo)</span>@endif</a>
                                            <span class="adm-row-sub">{{ \Illuminate\Support\Str::limit($item->message, 70) }}</span>
                                        </td>
                                        <td><span class="adm-row-sub">{{ $item->subjectLabel() }}</span></td>
                                        <td><span class="adm-row-sub" title="{{ $item->created_at->timezone($tz)->format('d/m/Y H:i') }}">{{ $item->created_at->timezone($tz)->locale('es')->diffForHumans() }}</span></td>
                                        <td><x-admin.status-badge :status="$item->status" :label="$item->statusLabel()" /></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if ($items->hasPages())<div class="adm-list-foot">{{ $items->onEachSide(1)->links() }}</div>@endif
                @elseif ($hasFilters)
                    <x-admin.empty-state icon="bi-search" title="Sin resultados">No hay mensajes que coincidan con la búsqueda.
                        <x-slot:actions><a class="btn btn-outline-secondary btn-sm" href="{{ route('admin.support.index') }}">Limpiar filtros</a></x-slot:actions>
                    </x-admin.empty-state>
                @else
                    <x-admin.empty-state icon="bi-chat-left-text" title="No hay mensajes todavía.">Los mensajes que la ciudadanía envíe desde la página Soporte aparecerán aquí.</x-admin.empty-state>
                @endif
            </div>
        </section>

        <x-admin.detail-panel id="supportDetail" title="Detalle del mensaje" :class="request()->integer('sel') ? 'show' : ''">
            @if ($selected)
                @php($mailSubject = 'Re: '.$selected->subjectLabel().' · '.\App\Models\SiteSetting::current()->short_name)
                <article class="adm-detail-card">
                    <header class="adm-detail-head">
                        <p class="eyebrow mb-1">{{ $selected->subjectLabel() }}</p>
                        <h2 class="adm-detail-title">{{ $selected->name }}</h2>
                        <x-admin.status-badge :status="$selected->status" :label="$selected->statusLabel()" />
                    </header>
                    <section class="adm-detail-section">
                        <h3>Mensaje</h3>
                        <p class="adm-support-message mb-0">{{ $selected->message }}</p>
                    </section>
                    <section class="adm-detail-section">
                        <h3>Datos de contacto</h3>
                        <dl class="adm-dl">
                            <div class="is-wide"><dt>Correo</dt><dd><a href="mailto:{{ $selected->email }}">{{ $selected->email }}</a></dd></div>
                            <div><dt>Teléfono</dt><dd>@if ($selected->phone)<a href="tel:{{ preg_replace('/[^0-9+]/', '', $selected->phone) }}">{{ $selected->phone }}</a>@else — @endif</dd></div>
                            <div><dt>Recibido</dt><dd>{{ $selected->created_at->timezone($tz)->format('d/m/Y H:i') }}</dd></div>
                            @if ($selected->handled_at)
                                <div class="is-wide"><dt>Última gestión</dt><dd>{{ $selected->handler?->name ?? 'Cuenta eliminada' }} · {{ $selected->handled_at->timezone($tz)->format('d/m/Y H:i') }}</dd></div>
                            @endif
                        </dl>
                    </section>
                    @can('support.update')
                        <form method="POST" action="{{ route('admin.support.update', $selected) }}" class="adm-detail-section vstack gap-3" data-adm-unsaved-guard novalidate>
                            @csrf @method('PUT')
                            @foreach ($keep as $name => $value)<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endforeach
                            <h3 class="mb-0">Gestión</h3>
                            @if ($errors->any())<div class="alert alert-danger mb-0" role="alert">{{ $errors->first() }}</div>@endif
                            <div>
                                <label class="form-label" for="status">Estado</label>
                                <select class="form-select" id="status" name="status">
                                    @foreach (SupportMessage::STATUSES as $value => $label)
                                        <option value="{{ $value }}" @selected(old('status', $selected->status) === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="form-label" for="internal_note">Nota interna</label>
                                <textarea class="form-control" id="internal_note" name="internal_note" rows="3" maxlength="2000" placeholder="Solo la ve el equipo del panel.">{{ old('internal_note', $selected->internal_note) }}</textarea>
                            </div>
                            <x-admin.form-actions class="mt-0">
                                <button class="btn btn-institutional" type="submit">Guardar</button>
                            </x-admin.form-actions>
                        </form>
                    @elseif ($selected->internal_note)
                        <section class="adm-detail-section">
                            <h3>Nota interna</h3>
                            <p class="adm-support-message mb-0">{{ $selected->internal_note }}</p>
                        </section>
                    @endcan
                    <footer class="adm-detail-actions">
                        <a class="btn btn-outline-secondary" href="mailto:{{ $selected->email }}?subject={{ rawurlencode($mailSubject) }}"><i class="bi bi-reply" aria-hidden="true"></i> Responder por correo</a>
                        @can('support.delete')
                            <form method="POST" action="{{ route('admin.support.destroy', $selected) }}" class="ms-auto" data-confirm="El mensaje de {{ $selected->name }} se eliminará definitivamente." data-confirm-title="¿Eliminar este mensaje?" data-confirm-button="Eliminar mensaje">
                                @csrf @method('DELETE')
                                <button class="btn btn-outline-danger" type="submit"><i class="bi bi-trash3" aria-hidden="true"></i> Eliminar</button>
                            </form>
                        @endcan
                    </footer>
                </article>
            @else
                <x-admin.empty-state icon="bi-cursor" title="Sin selección">Selecciona un mensaje para leerlo.</x-admin.empty-state>
            @endif
        </x-admin.detail-panel>
    </div>
@endsection
