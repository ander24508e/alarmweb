@extends('layouts.admin')

@section('title', 'Mi cuenta')

@section('content')
    <p class="eyebrow mb-2">Seguridad de la cuenta</p>
    <h1 class="h2 fw-bold mb-4">Mi cuenta</h1>
    <div class="row g-4">
        <div class="col-12 col-xl-6">
            <section class="admin-card h-100">
                <h2 class="h5 fw-bold">Datos de la cuenta</h2>
                <p class="text-secondary small">{{ $user->isOwner() ? 'Cuenta administrativa fija del portal. El nombre, el correo y la contraseña están definidos en el código.' : 'El nombre, el correo y el rol los gestiona un administrador desde Usuarios.' }}</p>
                <dl class="vstack gap-3 mb-0">
                    <div><dt class="form-label mb-1">Nombre</dt><dd class="form-control bg-light mb-0">{{ $user->name }}</dd></div>
                    <div><dt class="form-label mb-1">Correo electrónico</dt><dd class="form-control bg-light mb-0">{{ $user->email }}</dd></div>
                    <div><dt class="form-label mb-1">Rol</dt><dd class="form-control bg-light mb-0">{{ $user->roleLabel() }}{{ $user->isOwner() ? ' · Cuenta principal' : '' }}</dd></div>
                </dl>
            </section>
        </div>
        <div class="col-12 col-xl-6">
            <section class="admin-card h-100">
                <h2 class="h5 fw-bold">Cambiar contraseña</h2>
                @if ($user->isOwner())
                    <p class="text-secondary small mb-0"><i class="bi bi-lock" aria-hidden="true"></i> La contraseña de la cuenta principal está definida en el código del sistema y se restablece en cada despliegue. No se cambia desde el panel.</p>
                @else
                <p class="text-secondary small">Usa 12 caracteres o más, con mayúsculas, minúsculas, números y símbolos.</p>
                <form method="POST" action="{{ route('password.update') }}" class="vstack gap-3">
                    @csrf @method('PUT')
                    <div><label class="form-label" for="current_password">Contraseña actual</label><input id="current_password" name="current_password" type="password" class="form-control" autocomplete="current-password" required></div>
                    <div><label class="form-label" for="new_password">Nueva contraseña</label><input id="new_password" name="password" type="password" class="form-control" autocomplete="new-password" required></div>
                    <div><label class="form-label" for="password_confirmation">Confirmar nueva contraseña</label><input id="password_confirmation" name="password_confirmation" type="password" class="form-control" autocomplete="new-password" required></div>
                    @if ($errors->has('current_password') || $errors->has('password'))<p class="text-danger small mb-0">{{ $errors->first('current_password') ?: $errors->first('password') }}</p>@endif
                    <button class="btn btn-institutional align-self-start">Actualizar contraseña</button>
                </form>
                @endif
            </section>
        </div>
    </div>
@endsection
