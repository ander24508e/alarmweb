@extends('layouts.admin')

@section('title', 'Mi cuenta')

@section('content')
    <p class="eyebrow mb-2">Seguridad de la cuenta</p>
    <h1 class="h2 fw-bold mb-4">Mi cuenta</h1>
    <div class="row g-4">
        <div class="col-12 col-xl-6">
            <section class="admin-card h-100">
                <h2 class="h5 fw-bold">Datos del administrador</h2>
                <p class="text-secondary small">Esta cuenta administra el contenido del portal.</p>
                <form method="POST" action="{{ route('profile.update') }}" class="vstack gap-3">
                    @csrf @method('PATCH')
                    <div><label class="form-label" for="name">Nombre</label><input id="name" name="name" class="form-control" value="{{ old('name', $user->name) }}" required></div>
                    <div><label class="form-label" for="email">Correo electrónico</label><input id="email" name="email" type="email" class="form-control" value="{{ old('email', $user->email) }}" required></div>
                    @foreach ($errors->all() as $error)<p class="text-danger small mb-0">{{ $error }}</p>@endforeach
                    <button class="btn btn-institutional align-self-start">Guardar cambios</button>
                </form>
            </section>
        </div>
        <div class="col-12 col-xl-6">
            <section class="admin-card h-100">
                <h2 class="h5 fw-bold">Cambiar contraseña</h2>
                <p class="text-secondary small">Usa 12 caracteres o más, con mayúsculas, minúsculas, números y símbolos.</p>
                <form method="POST" action="{{ route('password.update') }}" class="vstack gap-3">
                    @csrf @method('PUT')
                    <div><label class="form-label" for="current_password">Contraseña actual</label><input id="current_password" name="current_password" type="password" class="form-control" autocomplete="current-password" required></div>
                    <div><label class="form-label" for="new_password">Nueva contraseña</label><input id="new_password" name="password" type="password" class="form-control" autocomplete="new-password" required></div>
                    <div><label class="form-label" for="password_confirmation">Confirmar nueva contraseña</label><input id="password_confirmation" name="password_confirmation" type="password" class="form-control" autocomplete="new-password" required></div>
                    @if ($errors->has('current_password') || $errors->has('password'))<p class="text-danger small mb-0">{{ $errors->first('current_password') ?: $errors->first('password') }}</p>@endif
                    <button class="btn btn-institutional align-self-start">Actualizar contraseña</button>
                </form>
            </section>
        </div>
    </div>
@endsection
