@php($admin = auth()->user())
@php($initials = collect(preg_split('/\s+/', trim($admin->name)))->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode(''))
<div class="dropdown">
    <button class="adm-user-btn" type="button" data-bs-toggle="dropdown" data-bs-offset="0,8" aria-expanded="false">
        <span class="adm-avatar" aria-hidden="true">{{ $initials }}</span>
        <span class="adm-user-name">{{ $admin->name }}</span>
        <i class="bi bi-chevron-down adm-user-caret" aria-hidden="true"></i>
    </button>
    <div class="dropdown-menu dropdown-menu-end adm-user-menu">
        <div class="adm-user-menu-head">
            <strong>{{ $admin->name }}</strong>
            <span>{{ $admin->email }}</span>
            <span class="adm-user-role"><i class="bi bi-shield-check" aria-hidden="true"></i> {{ $admin->roleLabel() }}</span>
        </div>
        <a class="dropdown-item {{ request()->routeIs('profile.edit') ? 'active' : '' }}" href="{{ route('profile.edit') }}"><i class="bi bi-person-lock" aria-hidden="true"></i> Mi cuenta</a>
        <a class="dropdown-item" href="{{ route('home') }}" target="_blank" rel="noopener noreferrer"><i class="bi bi-globe2" aria-hidden="true"></i> Ver portal público</a>
        <div class="dropdown-divider"></div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="dropdown-item adm-logout" type="submit"><i class="bi bi-box-arrow-right" aria-hidden="true"></i> Cerrar sesión</button>
        </form>
    </div>
</div>
