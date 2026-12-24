{{-- Ayuda de atajos de teclado (tecla ?). --}}
<div class="modal fade adm-shortcuts" id="admShortcutsHelp" tabindex="-1" aria-labelledby="admShortcutsHelpLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title" id="admShortcutsHelpLabel"><i class="bi bi-keyboard me-1" aria-hidden="true"></i> Atajos de teclado</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <h3>General</h3>
                <dl class="adm-shortcut-list">
                    <div><dt>Buscar sección o acción</dt><dd><kbd>Ctrl</kbd><kbd>K</kbd></dd></div>
                    <div><dt>Mostrar esta ayuda</dt><dd><kbd>?</kbd></dd></div>
                    <div><dt>Cerrar panel o ventana</dt><dd><kbd>Esc</kbd></dd></div>
                    <div><dt>Expandir o contraer el menú</dt><dd><kbd>[</kbd></dd></div>
                </dl>
                <h3>Ir a un módulo</h3>
                <dl class="adm-shortcut-list">
                    @foreach ($adminNav['modules'] as $module)
                        @continue(! $module['shortcut'])
                        <div><dt>{{ $module['label'] }}</dt><dd><kbd>G</kbd><kbd>{{ strtoupper($module['shortcut']) }}</kbd></dd></div>
                    @endforeach
                </dl>
                <h3>Listados</h3>
                <dl class="adm-shortcut-list">
                    <div><dt>Buscar en el listado</dt><dd><kbd>/</kbd></dd></div>
                    <div><dt>Mostrar u ocultar filtros</dt><dd><kbd>F</kbd></dd></div>
                    <div><dt>Crear un registro</dt><dd><kbd>N</kbd></dd></div>
                    <div><dt>Registro anterior / siguiente</dt><dd><kbd>↑</kbd><kbd>↓</kbd> o <kbd>K</kbd><kbd>J</kbd></dd></div>
                    <div><dt>Editar el seleccionado</dt><dd><kbd>Enter</kbd> o <kbd>E</kbd></dd></div>
                </dl>
                <h3>Formularios</h3>
                <dl class="adm-shortcut-list">
                    <div><dt>Guardar</dt><dd><kbd>Ctrl</kbd><kbd>S</kbd></dd></div>
                </dl>
            </div>
        </div>
    </div>
</div>
