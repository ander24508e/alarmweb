<x-guest-layout title="Confirma tu contraseña" description="Esta es un área protegida. Confirma tu contraseña para continuar.">
    <form method="POST" action="{{ route('password.confirm') }}" class="vstack gap-3">
        @csrf
        <div>
            <label class="form-label fw-semibold" for="password">Contraseña</label>
            <input class="form-control form-control-lg @error('password') is-invalid @enderror" id="password" name="password" type="password" autocomplete="current-password" required autofocus>
        </div>
        <button class="btn btn-institutional btn-lg w-100 mt-2" type="submit">Confirmar</button>
    </form>
</x-guest-layout>
