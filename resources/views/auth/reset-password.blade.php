<x-guest-layout title="Nueva contraseña" description="Elige una contraseña segura para la cuenta administradora.">
    <form method="POST" action="{{ route('password.store') }}" class="vstack gap-3">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <div>
            <label class="form-label fw-semibold" for="email">Correo institucional</label>
            <input class="form-control form-control-lg @error('email') is-invalid @enderror" id="email" name="email" type="email" value="{{ old('email', $request->email) }}" autocomplete="username" required autofocus>
        </div>
        <div>
            <label class="form-label fw-semibold" for="password">Nueva contraseña</label>
            <input class="form-control form-control-lg @error('password') is-invalid @enderror" id="password" name="password" type="password" autocomplete="new-password" required>
        </div>
        <div>
            <label class="form-label fw-semibold" for="password_confirmation">Confirmar contraseña</label>
            <input class="form-control form-control-lg" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
        </div>
        <button class="btn btn-institutional btn-lg w-100 mt-2" type="submit">Guardar contraseña</button>
    </form>
</x-guest-layout>
