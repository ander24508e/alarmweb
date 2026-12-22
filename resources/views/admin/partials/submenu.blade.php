@if ($current = $adminNav['current'])
    <nav class="adm-submenu" aria-label="Secciones de {{ $current['label'] }}">
        <span class="adm-submenu-module"><i class="bi {{ $current['icon'] }}" aria-hidden="true"></i> {{ $current['label'] }}</span>
        <ul class="adm-submenu-list">
            @foreach ($current['items'] as $item)
                <li>
                    <a class="adm-submenu-link {{ $item['active'] ? 'active' : '' }}" href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif>{{ $item['label'] }}</a>
                </li>
            @endforeach
        </ul>
    </nav>
@endif
