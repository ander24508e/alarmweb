// Módulo Roles: activar o quitar permisos del rol Usuario con un clic.
import { csrfToken } from './utils';
import { notify } from './feedback';

const matrix = document.querySelector('[data-perm-matrix]');

if (matrix) {
    const url = matrix.dataset.permMatrix;
    const roleId = matrix.dataset.roleId;

    const paint = (granted) => {
        matrix.querySelectorAll('[data-perm-toggle]').forEach((button) => {
            const on = granted.includes(button.dataset.permToggle);
            button.classList.toggle('is-on', on);
            button.setAttribute('aria-pressed', String(on));
            button.title = on ? 'Clic para quitar' : 'Clic para activar';
            button.querySelector('i').className = on ? 'bi bi-check-circle-fill adm-perm-yes' : 'bi bi-x-circle adm-perm-no';
        });
        const count = document.querySelector(`[data-role-count="${roleId}"]`);
        if (count) count.textContent = String(granted.length);
    };

    matrix.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-perm-toggle]');
        if (!button || button.classList.contains('is-busy')) return;

        const granted = button.getAttribute('aria-pressed') !== 'true';
        button.classList.add('is-busy');

        try {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrfToken() || document.querySelector('meta[name="csrf-token"]')?.content || '',
                },
                body: JSON.stringify({ permission: button.dataset.permToggle, granted }),
            });
            const data = await response.json().catch(() => ({}));
            if (!response.ok) throw new Error(data.message || 'No se pudo cambiar el permiso.');
            paint(data.permissions ?? []);
            notify(data.message ?? 'Permiso actualizado.');
        } catch (error) {
            notify(error.message || 'No se pudo cambiar el permiso.', 'error');
        } finally {
            button.classList.remove('is-busy');
        }
    });
}
