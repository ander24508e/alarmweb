@extends('layouts.admin')

@section('title', 'Usuarios')

@use('App\Support\Permissions\AccountRules')

@php
    $actor = auth()->user();
    $tz = 'America/Guayaquil';
    $hasFilters = $search !== '' || $state !== '' || $roleFilter;
    $activeFilters = ($roleFilter ? 1 : 0) + ($state !== '' ? 1 : 0);
    $roleOptions = ['' => 'Todos los roles'] + $roles->pluck('name', 'id')->all();
    $canChangeAccess = $editing->exists ? AccountRules::canChangeAccess($actor, $editing) : true;
    $selectedRoleId = (int) old('role_id', $editing->roles->first()?->id ?? $assignableRoles->firstWhere('name', \App\Models\Role::USER)?->id);
@endphp

@section('heading')
    <x-admin.page-header title="Usuarios" :count="$total" />
@endsection

@section('toolbar')
    <form class="adm-filters" id="admFilterForm" method="GET" action="{{ route('admin.users.index') }}" role="search" aria-label="Filtrar usuarios" data-adm-autosubmit>
        <x-admin.search-field :value="$search" placeholder="Buscar por nombre o correo…" label="Buscar usuarios" />
        <noscript><button class="btn btn-light btn-sm" type="submit">Aplicar</button></noscript>
        <div class="adm-toolbar-actions">
            <x-admin.filter-toggle target="admFilters" :active="$activeFilters" />
            @can('users.create')
                <a class="btn btn-light" href="{{ route('admin.users.index', ['nuevo' => 1]) }}" data-shortcut="create"><i class="bi bi-person-plus" aria-hidden="true"></i> Nuevo usuario <kbd class="adm-kbd-inline">N</kbd></a>
            @endcan
        </div>
    </form>
@endsection

@section('filters')
    <x-admin.filter-drawer id="admFilters" :clear-url="route('admin.users.index', array_filter(['q' => $search]))" :active="$activeFilters">
        <x-admin.toolbar-select form="admFilterForm" name="rol" label="Rol" :options="$roleOptions" :selected="(string) $roleFilter" />
        <x-admin.toolbar-select form="admFilterForm" name="estado" label="Estado" :options="\App\Http\Controllers\Admin\UserAdminController::STATES" :selected="$state" />
    </x-admin.filter-drawer>
@endsection

@section('content')
    @if ($errors->has('user'))<div class="alert alert-danger" role="alert">{{ $errors->first('user') }}</div>@endif

    <div class="adm-split">
        <section class="adm-split-main" aria-label="Usuarios registrados">
            <div class="adm-list">
                @if ($items->isNotEmpty())
                    <div class="adm-list-head"><span class="adm-list-summary" role="status">{{ $items->firstItem() }}–{{ $items->lastItem() }} de {{ $items->total() }} {{ $items->total() === 1 ? 'usuario' : 'usuarios' }}</span></div>
                    <div class="adm-table-wrap">
                        <table class="table adm-table align-middle">
                            <thead><tr><th scope="col">Nombre</th><th scope="col">Rol</th><th scope="col">Estado</th></tr></thead>
                            <tbody>
                                @foreach ($items as $item)
                                    @php($isSelected = $selected && $selected->id === $item->id)
                                    <tr @class(['adm-row', 'is-selected' => $isSelected]) @if ($isSelected) aria-current="true" @endif>
                                        <td class="adm-row-main">
                                            <a class="adm-row-link" href="{{ request()->fullUrlWithQuery(['sel' => $item->id, 'edit' => null, 'nuevo' => null]) }}">{{ $item->name }}</a>
                                            <span class="adm-row-sub">{{ $item->email }}</span>
                                        </td>
                                        <td>
                                            {{ $item->roleLabel() }}
                                            @if ($item->isOwner())<span class="adm-owner-badge ms-1" title="Cuenta fija: no se puede eliminar"><i class="bi bi-lock-fill" aria-hidden="true"></i> Principal</span>@endif
                                        </td>
                                        <td><x-admin.status-badge :status="$item->active ? 'active' : 'paused'" :label="$item->active ? 'Activo' : 'Desactivado'" /></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if ($items->hasPages())<div class="adm-list-foot">{{ $items->onEachSide(1)->links() }}</div>@endif
                @elseif ($hasFilters)
                    <x-admin.empty-state icon="bi-search" title="Sin resultados">No hay usuarios que coincidan con la búsqueda.
                        <x-slot:actions><a class="btn btn-outline-secondary btn-sm" href="{{ route('admin.users.index') }}">Limpiar filtros</a></x-slot:actions>
                    </x-admin.empty-state>
                @else
                    <x-admin.empty-state icon="bi-people" title="No hay usuarios.">Crea la primera cuenta con el botón Nuevo usuario.</x-admin.empty-state>
                @endif
            </div>
        </section>

        <x-admin.detail-panel id="userDetail" :title="$showForm ? ($editing->exists ? 'Editar usuario' : 'Nuevo usuario') : 'Detalle del usuario'" :class="$showForm ? 'show' : ''">
            @if ($showForm)
                <article class="adm-detail-card">
                    <header class="adm-detail-head">
                        <p class="eyebrow mb-1">{{ $editing->exists ? 'Editar usuario' : 'Nuevo usuario' }}</p>
                        <h2 class="adm-detail-title">{{ $editing->exists ? $editing->name : 'Nueva cuenta del panel' }}</h2>
                    </header>
                    @if ($errors->any() && ! $errors->has('user'))<div class="alert alert-danger mb-0" role="alert">{{ $errors->first() }}</div>@endif
                    <form method="POST" action="{{ $editing->exists ? route('admin.users.update', $editing) : route('admin.users.store') }}" class="adm-detail-section vstack gap-3" data-adm-unsaved-guard novalidate>
                        @csrf @if ($editing->exists) @method('PUT') @endif
                        <div><label class="form-label" for="name">Nombre <span class="text-danger" aria-hidden="true">*</span></label><input class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $editing->name) }}" maxlength="120" required autocomplete="off"></div>
                        <div><label class="form-label" for="email">Correo electrónico <span class="text-danger" aria-hidden="true">*</span></label><input class="form-control @error('email') is-invalid @enderror" id="email" name="email" type="email" value="{{ old('email', $editing->email) }}" maxlength="180" required autocomplete="off"><div class="form-text">Con este correo inicia sesión.</div></div>

                        @if ($canChangeAccess)
                            <div>
                                <label class="form-label" for="role_id">Rol <span class="text-danger" aria-hidden="true">*</span></label>
                                <select class="form-select @error('role_id') is-invalid @enderror" id="role_id" name="role_id" required>
                                    @foreach ($assignableRoles as $role)
                                        <option value="{{ $role->id }}" @selected($selectedRoleId === $role->id)>{{ $role->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="form-label" for="password">{{ $editing->exists ? 'Nueva contraseña' : 'Contraseña' }} @unless ($editing->exists)<span class="text-danger" aria-hidden="true">*</span>@endunless</label>
                                <input class="form-control @error('password') is-invalid @enderror" id="password" name="password" type="password" autocomplete="new-password" @unless ($editing->exists) required @endunless>
                                <div class="form-text">{{ $editing->exists ? 'Déjala vacía para no cambiarla. ' : '' }}12 caracteres o más, con mayúsculas, minúsculas, números y símbolos.</div>
                            </div>
                            <div><label class="form-label" for="password_confirmation">Confirmar contraseña</label><input class="form-control" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password"></div>
                            <div><input type="hidden" name="active" value="0"><div class="form-check form-switch"><input class="form-check-input" id="active" name="active" type="checkbox" value="1" @checked(old('active', $editing->exists ? $editing->active : true))><label class="form-check-label" for="active">Cuenta activa</label></div><div class="form-text">Una cuenta desactivada no puede iniciar sesión.</div></div>
                        @else
                            <p class="adm-lock-note mb-0"><i class="bi bi-lock" aria-hidden="true"></i>
                                <span>{{ $actor->is($editing) ? 'No puedes cambiar tu propio rol, estado ni contraseña desde aquí. Tu contraseña se cambia en Mi cuenta.' : 'Solo la cuenta principal puede cambiar el rol, el estado o la contraseña de otro administrador.' }}</span>
                            </p>
                        @endif

                        <x-admin.form-actions class="mt-0">
                            <a class="btn btn-outline-secondary" href="{{ route('admin.users.index', $editing->exists ? ['sel' => $editing->id] : []) }}">Cancelar</a>
                            <button class="btn btn-institutional" type="submit">{{ $editing->exists ? 'Guardar cambios' : 'Crear usuario' }}</button>
                        </x-admin.form-actions>
                    </form>
                </article>
            @elseif ($selected)
                <article class="adm-detail-card">
                    <header class="adm-detail-head">
                        <p class="eyebrow mb-1">{{ $selected->roleLabel() }}</p>
                        <h2 class="adm-detail-title">{{ $selected->name }}</h2>
                        <span class="adm-status-group">
                            <x-admin.status-badge :status="$selected->active ? 'active' : 'paused'" :label="$selected->active ? 'Activo' : 'Desactivado'" />
                            @if ($selected->isOwner())<span class="adm-owner-badge"><i class="bi bi-lock-fill" aria-hidden="true"></i> Cuenta principal</span>@endif
                        </span>
                    </header>
                    <section class="adm-detail-section">
                        <h3>Datos</h3>
                        <dl class="adm-dl">
                            <div class="is-wide"><dt>Correo electrónico</dt><dd>{{ $selected->email }}</dd></div>
                            <div><dt>Creado</dt><dd>{{ $selected->created_at?->timezone($tz)->format('d/m/Y H:i') ?? '—' }}</dd></div>
                            <div><dt>Actualizado</dt><dd>{{ $selected->updated_at?->timezone($tz)->format('d/m/Y H:i') ?? '—' }}</dd></div>
                        </dl>
                    </section>
                    @if ($selected->isOwner())
                        <section class="adm-detail-section">
                            <p class="adm-lock-note mb-0"><i class="bi bi-shield-lock" aria-hidden="true"></i><span>Cuenta fija del sistema: tiene acceso total y no se puede eliminar, desactivar ni cambiar de rol. Su contraseña se cambia desde Mi cuenta.</span></p>
                        </section>
                    @endif
                    <footer class="adm-detail-actions">
                        @if (AccountRules::canEdit($actor, $selected))
                            <a class="btn btn-institutional" href="{{ route('admin.users.index', ['edit' => $selected->id]) }}"><i class="bi bi-pencil-square" aria-hidden="true"></i> Editar</a>
                        @endif
                        @if (AccountRules::canDelete($actor, $selected))
                            <form method="POST" action="{{ route('admin.users.destroy', $selected) }}" class="ms-auto" data-confirm="La cuenta de {{ $selected->email }} se eliminará y ya no podrá iniciar sesión." data-confirm-title="¿Eliminar este usuario?" data-confirm-button="Eliminar usuario">
                                @csrf @method('DELETE')
                                <button class="btn btn-outline-danger" type="submit"><i class="bi bi-trash3" aria-hidden="true"></i> Eliminar</button>
                            </form>
                        @endif
                    </footer>
                </article>
            @else
                <x-admin.empty-state icon="bi-cursor" title="Sin selección">Selecciona un usuario para ver su detalle.</x-admin.empty-state>
            @endif
        </x-admin.detail-panel>
    </div>
@endsection
