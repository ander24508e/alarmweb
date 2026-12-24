{{-- Paleta de comandos (Ctrl + K): ir a cualquier sección o acción del panel. --}}
<div class="modal adm-cmd" id="admCommandPalette" tabindex="-1" aria-labelledby="admCommandPaletteLabel" aria-hidden="true" data-adm-palette>
    <div class="modal-dialog">
        <div class="modal-content">
            <h2 class="visually-hidden" id="admCommandPaletteLabel">Ir a una sección</h2>
            <div class="adm-cmd-search">
                <i class="bi bi-search" aria-hidden="true"></i>
                <input type="text" placeholder="Buscar sección o acción…" aria-label="Buscar sección o acción" aria-controls="admCommandList" autocomplete="off" data-adm-palette-input>
                <kbd>Esc</kbd>
            </div>
            <ul class="adm-cmd-list" id="admCommandList" role="listbox" aria-label="Resultados" data-adm-palette-list>
                @foreach ($adminNav['modules'] as $module)
                    <li class="adm-cmd-group" role="presentation">{{ $module['label'] }}</li>
                    @foreach ($module['items'] as $item)
                        <li role="presentation">
                            <a class="adm-cmd-item" role="option" href="{{ $item['url'] }}" data-adm-palette-item data-keywords="{{ $module['label'] }} {{ $item['label'] }}">
                                <i class="bi {{ $item['icon'] ?? $module['icon'] }}" aria-hidden="true"></i>
                                <span>{{ $item['label'] }}</span>
                                @if ($loop->first && $module['shortcut'])<small><kbd>G</kbd> <kbd>{{ strtoupper($module['shortcut']) }}</kbd></small>@endif
                            </a>
                        </li>
                    @endforeach
                @endforeach
                <li class="adm-cmd-group" role="presentation">Acciones</li>
                @can('content.create')
                <li role="presentation"><a class="adm-cmd-item" role="option" href="{{ route('admin.content.create', ['type' => 'news']) }}" data-adm-palette-item data-keywords="crear nueva noticia publicar"><i class="bi bi-plus-lg" aria-hidden="true"></i><span>Crear noticia</span></a></li>
                @endcan
                @can('content.create')
                <li role="presentation"><a class="adm-cmd-item" role="option" href="{{ route('admin.content.create', ['type' => 'trainings']) }}" data-adm-palette-item data-keywords="crear nueva capacitacion programar evento"><i class="bi bi-plus-lg" aria-hidden="true"></i><span>Programar capacitación</span></a></li>
                @endcan
                @can('content.create')
                <li role="presentation"><a class="adm-cmd-item" role="option" href="{{ route('admin.content.create', ['type' => 'campaigns']) }}" data-adm-palette-item data-keywords="crear nueva campaña"><i class="bi bi-plus-lg" aria-hidden="true"></i><span>Crear campaña</span></a></li>
                @endcan
                @can('media.create')
                <li role="presentation"><a class="adm-cmd-item" role="option" href="{{ route('admin.media.index') }}#subir" data-adm-palette-item data-keywords="subir archivo imagen pdf multimedia cargar"><i class="bi bi-cloud-arrow-up" aria-hidden="true"></i><span>Subir archivo</span></a></li>
                @endcan
                @can('redirects.create')
                <li role="presentation"><a class="adm-cmd-item" role="option" href="{{ route('admin.redirects.index', ['nuevo' => 1]) }}" data-adm-palette-item data-keywords="crear enlace corto qr nuevo"><i class="bi bi-qr-code" aria-hidden="true"></i><span>Nuevo enlace corto y QR</span></a></li>
                @endcan
                @can('users.create')
                <li role="presentation"><a class="adm-cmd-item" role="option" href="{{ route('admin.users.index', ['nuevo' => 1]) }}" data-adm-palette-item data-keywords="crear nuevo usuario cuenta administrador acceso"><i class="bi bi-person-plus" aria-hidden="true"></i><span>Crear usuario</span></a></li>
                @endcan
                <li role="presentation"><a class="adm-cmd-item" role="option" href="{{ route('home') }}" target="_blank" rel="noopener noreferrer" data-adm-palette-item data-keywords="ver portal publico sitio web"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i><span>Ver portal público</span></a></li>
            </ul>
            <p class="adm-cmd-empty" data-adm-palette-empty hidden>No se encontraron secciones.</p>
            <div class="adm-cmd-foot" aria-hidden="true"><span><kbd>↑</kbd> <kbd>↓</kbd> moverse</span><span><kbd>Enter</kbd> abrir</span><span><kbd>?</kbd> todos los atajos</span></div>
        </div>
    </div>
</div>
