<x-guest-layout title="Verifica tu correo" description="Antes de continuar, confirma tu correo con el enlace que te enviamos. Si no lo recibiste, puedes solicitar otro.">
    @if (session('status') == 'verification-link-sent')
        <div class="alert alert-success" role="status">Te enviamos un nuevo enlace de verificación.</div>
    @endif
    <div class="vstack gap-2">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button class="btn btn-institutional btn-lg w-100" type="submit">Reenviar enlace de verificación</button>
        </form>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="btn btn-link w-100" type="submit">Cerrar sesión</button>
        </form>
    </div>
</x-guest-layout>
