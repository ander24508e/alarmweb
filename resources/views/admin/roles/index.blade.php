@extends('layouts.admin')

@section('title', 'Roles')

@php
    $actorPermissions = auth()->user()->isOwner()
        ? collect(\App\Support\Permissions\PermissionCatalog::names())
        : auth()->user()->getAllPermissions()->pluck('name');
    $checked = collect(old('permissions', $editing->exists ? $editing->permissions->pluck('name')->all() : []));
@endphp

@section('heading')
    <x-admin.page-header title="Roles" :count="$roles->count()" />
@endsection

@section('toolbar')
    <div class="adm-filters">
        <div class="adm-toolbar-actions ms-auto">
            @can('roles.create')
                <a class="btn btn-light" href="{{ route('admin.roles.index', ['nuevo' => 1]) }}" data-shortcut="create"><i class="bi bi-plus-lg" aria-hidden="true"></i> Nuevo rol <kbd class="adm-kbd-inline">N</kbd></a>
            @endcan
        </div>
    </div>
@endsection

@section('content')
    @if ($errors->has('role'))<div class="alert alert-danger" role="alert">{{ $errors->first('role') }}</div>@endif

    <div class="adm-split">
        <section class="adm-split-main" aria-label="Roles registrados">
            <div class="adm-list">
                <div class="adm-list-head"><span class="adm-list-summary" role="status">{{ $roles->count() }} {{ $roles->count() === 1 ? 'rol' : 'roles' }}</span></div>
                <div class="adm-table-wrap">
                    <table class="table adm-table align-middle">
                        <thead><tr><th scope="col">Rol</th><th scope="col">Permisos</th><th scope="col">Usuarios</th></tr></thead>
                        <tbody>
                            @foreach ($roles as $role)
                                @php($isSelected = $selected && $selected->id === $role->id)
                                <tr @class(['adm-row', 'is-selected' => $isSelected]) @if ($isSelected) aria-current="true" @endif>
                                    <td class="adm-row-main">
                                        <a class="adm-row-link" href="{{ route('admin.roles.index', ['sel' => $role->id]) }}">{{ $role->name }}</a>
                                        <span class="adm-row-sub">{{ $role->description ?: 'Rol personalizado' }}</span>
                                    </td>
                                    <td data-role-count="{{ $role->id }}">{{ $role->permissions->count() }}</td>
                                    <td>
                                        {{ $counts[$role->id] ?? 0 }}
                                        @if ($role->is_system)<span class="adm-owner-badge ms-1"><i class="bi bi-lock-fill" aria-hidden="true"></i> Sistema</span>@endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <x-admin.detail-panel id="roleDetail" :title="$showForm ? ($editing->exists ? 'Editar rol' : 'Nuevo rol') : 'Detalle del rol'" :class="$showForm ? 'show' : ''">
            @if ($showForm)
                <article class="adm-detail-card">
                    <header class="adm-detail-head">
                        <p class="eyebrow mb-1">{{ $editing->exists ? 'Editar rol' : 'Nuevo rol' }}</p>
                        <h2 class="adm-detail-title">{{ $editing->exists ? $editing->name : 'Rol personalizado' }}</h2>
                    </header>
                    @if ($errors->any() && ! $errors->has('role'))<div class="alert alert-danger mb-0" role="alert">{{ $errors->first() }}</div>@endif
                    <form method="POST" action="{{ $editing->exists ? route('admin.roles.update', $editing) : route('admin.roles.store') }}" class="adm-detail-section vstack gap-3" data-adm-unsaved-guard novalidate>
                        @csrf @if ($editing->exists) @method('PUT') @endif
                        <div><label class="form-label" for="name">Nombre del rol <span class="text-danger" aria-hidden="true">*</span></label><input class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $editing->name) }}" maxlength="60" required></div>
                        <div><label class="form-label" for="description">Descripción</label><input class="form-control" id="description" name="description" value="{{ old('description', $editing->description) }}" maxlength="180"></div>
                        <div>
                            <p class="form-label mb-2">Permisos</p>
                            <div class="adm-table-wrap">
                                <table class="adm-perm-matrix">
                                    <thead><tr><th scope="col">Módulo</th>@foreach ($actions as $label)<th scope="col">{{ $label }}</th>@endforeach</tr></thead>
                                    <tbody>
                                        @foreach ($modules as $module => $definition)
                                            <tr>
                                                <th scope="row">{{ $definition['label'] }}</th>
                                                @foreach ($actions as $action => $label)
                                                    @php($permission = $module.'.'.$action)
                                                    <td>
                                                        @if (in_array($action, $definition['actions'], true))
                                                            <input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $permission }}" id="perm-{{ $module }}-{{ $action }}"
                                                                aria-label="{{ $label }} en {{ $definition['label'] }}"
                                                                @checked($checked->contains($permission)) @disabled(! $actorPermissions->contains($permission))>
                                                        @else
                                                            <span class="adm-perm-cell-off" aria-hidden="true">—</span>
                                                        @endif
                                                    </td>
                                                @endforeach
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <div class="form-text">Crear, editar o eliminar sin «Ver» no tiene efecto: marca también «Ver» en ese módulo.</div>
                        </div>
                        <x-admin.form-actions class="mt-0">
                            <a class="btn btn-outline-secondary" href="{{ route('admin.roles.index', $editing->exists ? ['sel' => $editing->id] : []) }}">Cancelar</a>
                            <button class="btn btn-institutional" type="submit">{{ $editing->exists ? 'Guardar cambios' : 'Crear rol' }}</button>
                        </x-admin.form-actions>
                    </form>
                </article>
            @elseif ($selected)
                @php($granted = $selected->permissions->pluck('name'))
                @php($toggleable = $selected->name === \App\Models\Role::USER && (auth()->user()->isOwner() || auth()->user()->hasRole(\App\Models\Role::ADMIN)) && auth()->user()->can('roles.update'))
                @php($restrictedModules = \App\Support\Permissions\PermissionCatalog::restrictedFromReaders())
                <article class="adm-detail-card">
                    <header class="adm-detail-head">
                        <p class="eyebrow mb-1">{{ $selected->is_system ? 'Rol del sistema' : 'Rol personalizado' }}</p>
                        <h2 class="adm-detail-title">{{ $selected->name }}</h2>
                        @if ($selected->description)<p class="text-secondary mb-0">{{ $selected->description }}</p>@endif
                    </header>
                    <section class="adm-detail-section" @if ($toggleable) data-perm-matrix="{{ route('admin.roles.toggle', $selected) }}" data-role-id="{{ $selected->id }}" @endif>
                        <h3>Permisos</h3>
                        @if ($toggleable)<p class="small text-secondary mb-2">Haz clic en un permiso para activarlo o quitarlo. El cambio se guarda al instante.</p>@endif
                        <div class="adm-table-wrap">
                            <table class="adm-perm-matrix">
                                <thead><tr><th scope="col">Módulo</th>@foreach ($actions as $label)<th scope="col">{{ $label }}</th>@endforeach</tr></thead>
                                <tbody>
                                    @foreach ($modules as $module => $definition)
                                        <tr>
                                            <th scope="row">{{ $definition['label'] }}</th>
                                            @foreach ($actions as $action => $label)
                                                @php($permission = $module.'.'.$action)
                                                @php($isGranted = $granted->contains($permission))
                                                <td>
                                                    @if (! in_array($action, $definition['actions'], true))
                                                        <span class="adm-perm-cell-off" aria-hidden="true">—</span>
                                                    @elseif ($toggleable && ! in_array($module, $restrictedModules, true))
                                                        <button type="button" @class(['adm-perm-toggle', 'is-on' => $isGranted]) data-perm-toggle="{{ $permission }}"
                                                            aria-pressed="{{ $isGranted ? 'true' : 'false' }}" aria-label="{{ $label }} en {{ $definition['label'] }}"
                                                            title="{{ $isGranted ? 'Clic para quitar' : 'Clic para activar' }}">
                                                            <i @class(['bi', 'bi-check-circle-fill adm-perm-yes' => $isGranted, 'bi-x-circle adm-perm-no' => ! $isGranted]) aria-hidden="true"></i>
                                                        </button>
                                                    @elseif ($isGranted)
                                                        <i class="bi bi-check-circle-fill adm-perm-yes" aria-label="Permitido"></i>
                                                    @elseif ($toggleable)
                                                        <i class="bi bi-lock adm-perm-locked" aria-label="Bloqueado para este rol" title="Bloqueado para este rol"></i>
                                                    @else
                                                        <i class="bi bi-x-circle adm-perm-no" aria-label="No permitido"></i>
                                                    @endif
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <p class="small text-secondary mt-2 mb-0">{{ $counts[$selected->id] ?? 0 }} {{ ($counts[$selected->id] ?? 0) === 1 ? 'usuario tiene' : 'usuarios tienen' }} este rol.</p>
                    </section>
                    @if ($selected->is_system)
                        <section class="adm-detail-section">
                            <p class="adm-lock-note mb-0"><i class="bi bi-lock" aria-hidden="true"></i><span>
                                @if ($selected->name === \App\Models\Role::ADMIN)
                                    Rol fijo del sistema: siempre tiene todos los permisos y no se puede eliminar.
                                @else
                                    Rol fijo del sistema: no se puede eliminar. Usuarios y Roles están bloqueados para este rol.
                                @endif
                            </span></p>
                        </section>
                    @else
                        <footer class="adm-detail-actions">
                            @can('roles.update')
                                <a class="btn btn-institutional" href="{{ route('admin.roles.index', ['edit' => $selected->id]) }}"><i class="bi bi-pencil-square" aria-hidden="true"></i> Editar</a>
                            @endcan
                            @can('roles.delete')
                                <form method="POST" action="{{ route('admin.roles.destroy', $selected) }}" class="ms-auto" data-confirm="El rol «{{ $selected->name }}» se eliminará." data-confirm-title="¿Eliminar este rol?" data-confirm-button="Eliminar rol">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-outline-danger" type="submit"><i class="bi bi-trash3" aria-hidden="true"></i> Eliminar</button>
                                </form>
                            @endcan
                        </footer>
                    @endif
                </article>
            @else
                <x-admin.empty-state icon="bi-cursor" title="Sin selección">Selecciona un rol para ver sus permisos.</x-admin.empty-state>
            @endif
        </x-admin.detail-panel>
    </div>
@endsection
