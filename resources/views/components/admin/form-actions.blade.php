{{-- Acciones fijas al pie del formulario. --}}
<div {{ $attributes->class('admin-form-actions d-flex flex-wrap align-items-center justify-content-end gap-2') }}>
    <span class="adm-unsaved-hint me-auto" data-adm-unsaved-hint hidden><i class="bi bi-circle-fill" aria-hidden="true"></i> Cambios sin guardar</span>
    <span class="adm-kbd-hint d-none d-md-inline"><kbd>Ctrl</kbd> + <kbd>S</kbd> para guardar</span>
    {{ $slot }}
</div>
