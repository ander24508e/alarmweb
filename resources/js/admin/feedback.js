// Retroalimentación: notificaciones flotantes, confirmaciones visuales,
// errores por pestaña, aviso de cambios sin guardar y Ctrl + S.
import { Toast, Tab } from 'bootstrap';
import Swal from 'sweetalert2';

// ---- Notificaciones flotantes -----------------------------------------

const toastStack = document.querySelector('[data-adm-toasts]');

const initToast = (element) => {
    Toast.getOrCreateInstance(element, { delay: Number(element.dataset.bsDelay) || 5000 }).show();
    element.addEventListener('hidden.bs.toast', () => element.remove(), { once: true });
};

toastStack?.querySelectorAll('.toast').forEach(initToast);

/** Muestra una notificación: notify('Archivo cargado', 'success' | 'error' | 'info'). */
export const notify = (message, tone = 'success') => {
    if (!toastStack) return;
    const icons = { success: 'bi-check-circle-fill', error: 'bi-exclamation-octagon-fill', info: 'bi-info-circle-fill' };
    const toast = document.createElement('div');
    toast.className = `toast adm-toast is-${tone}`;
    toast.setAttribute('role', tone === 'error' ? 'alert' : 'status');
    toast.innerHTML = `<i class="bi ${icons[tone] ?? icons.info}" aria-hidden="true"></i><span></span><button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Cerrar aviso"></button>`;
    toast.querySelector('span').textContent = message;
    toastStack.append(toast);
    initToast(toast);
};

// ---- Confirmaciones visuales (SweetAlert2) -----------------------------

const confirmDialog = Swal.mixin({
    customClass: {
        popup: 'adm-swal',
        confirmButton: 'btn btn-danger',
        cancelButton: 'btn btn-outline-secondary',
    },
    buttonsStyling: false,
    reverseButtons: true,
    focusCancel: true,
    showCancelButton: true,
    cancelButtonText: 'Cancelar',
    icon: 'warning',
    iconColor: '#D4213A',
});

/** Formularios con data-confirm="mensaje" piden confirmación antes de enviarse. */
export const enhanceConfirmations = (root = document) => {
    root.querySelectorAll('form[data-confirm]:not([data-confirm-ready])').forEach((form) => {
        form.dataset.confirmReady = '';
        form.addEventListener('submit', async (event) => {
            if (form.dataset.confirmed === 'true') return;
            event.preventDefault();
            const result = await confirmDialog.fire({
                title: form.dataset.confirmTitle || '¿Confirmas esta acción?',
                text: form.dataset.confirm,
                confirmButtonText: form.dataset.confirmButton || 'Confirmar',
            });
            if (!result.isConfirmed) return;
            form.dataset.confirmed = 'true';
            form.requestSubmit(event.submitter ?? undefined);
        });
    });
};

enhanceConfirmations();

// ---- Errores de validación: marcar campos y pestañas ------------------

const errorKeys = (() => {
    try { return JSON.parse(document.body.dataset.admErrors || '[]'); } catch { return []; }
})();

if (errorKeys.length) {
    // "colors.primary" → name="colors[primary]"
    const toName = (key) => key.split('.').map((part, index) => (index === 0 ? part : `[${part}]`)).join('');
    let firstPane = null;

    errorKeys.forEach((key) => {
        document.querySelectorAll(`[name="${CSS.escape(toName(key))}"]`).forEach((field) => {
            if (field.type === 'hidden') return;
            field.classList.add('is-invalid');
            field.setAttribute('aria-invalid', 'true');
            const pane = field.closest('.tab-pane');
            if (!pane) return;
            firstPane ??= pane;
            document.querySelector(`[data-bs-target="#${CSS.escape(pane.id)}"]`)?.classList.add('has-error');
        });
    });

    document.querySelectorAll('.admin-tabbar .nav-link.has-error').forEach((tab) => {
        tab.setAttribute('title', 'Esta pestaña tiene campos por revisar');
    });

    // Si la pestaña activa no tiene errores, abrir la primera que sí los tenga.
    const activePane = firstPane?.closest('.tab-content')?.querySelector('.tab-pane.active');
    if (firstPane && activePane && !activePane.querySelector('.is-invalid')) {
        const trigger = document.querySelector(`[data-bs-target="#${CSS.escape(firstPane.id)}"]`);
        if (trigger) Tab.getOrCreateInstance(trigger).show();
    }

    document.querySelectorAll('.is-invalid').forEach((field) => {
        field.addEventListener('input', () => {
            field.classList.remove('is-invalid');
            field.removeAttribute('aria-invalid');
        }, { once: true });
    });
}

// ---- Cambios sin guardar ------------------------------------------------

const guardedForms = Array.from(document.querySelectorAll('form[data-adm-unsaved-guard]'));
const dirtyForms = new Set();

guardedForms.forEach((form) => {
    const hint = form.querySelector('[data-adm-unsaved-hint]');
    const markDirty = () => {
        dirtyForms.add(form);
        if (hint) hint.hidden = false;
    };
    form.addEventListener('input', markDirty);
    form.addEventListener('change', markDirty);
    form.addEventListener('submit', () => dirtyForms.delete(form));
});

/** Marca un formulario como sin cambios (por ejemplo, al cargar otro registro en el mismo panel). */
export const markClean = (form) => {
    dirtyForms.delete(form);
    form?.querySelector('[data-adm-unsaved-hint]')?.setAttribute('hidden', '');
};

window.addEventListener('beforeunload', (event) => {
    if (dirtyForms.size === 0) return;
    event.preventDefault();
    event.returnValue = '';
});

// ---- Ctrl + S guarda el formulario principal -------------------------

document.addEventListener('keydown', (event) => {
    if (!(event.ctrlKey || event.metaKey) || event.key.toLowerCase() !== 's') return;

    const focusedForm = document.activeElement?.closest?.('form[method="POST"], form[method="post"]');
    const form = (focusedForm && focusedForm.matches('[data-adm-unsaved-guard], [data-tabbed-form]'))
        ? focusedForm
        : document.querySelector('form[data-adm-unsaved-guard]') ?? document.querySelector('form[data-tabbed-form]');
    if (!form) return;

    event.preventDefault();
    form.requestSubmit();
});
