<x-guest-layout title="Recuperar contraseña" description="Escribe el correo de la cuenta y te enviaremos un enlace para elegir una nueva contraseña.">
    <form method="POST" action="{{ route('password.email') }}" class="vstack gap-3">
        @csrf
        <div>
            <label class="form-label fw-semibold" for="email">Correo institucional</label>
            <input class="form-control form-control-lg @error('email') is-invalid @enderror" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
        </div>
        <button class="btn btn-institutional btn-lg w-100 mt-2" type="submit">Enviar enlace de recuperación</button>
    </form>
</x-guest-layout>
