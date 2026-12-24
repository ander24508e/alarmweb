// Botón con un ojo para mostrar u ocultar la contraseña.
// Se aplica a todo <input type="password">, salvo los marcados con data-no-reveal.
// Sin JavaScript el campo funciona igual, solo sin el botón.

const SHOW = 'Mostrar contraseña';
const HIDE = 'Ocultar contraseña';

function enhance(input) {
    if (input.dataset.revealReady || 'noReveal' in input.dataset) return;
    input.dataset.revealReady = '1';

    const wrapper = document.createElement('div');
    wrapper.className = 'pw-field';
    input.parentNode.insertBefore(wrapper, input);
    wrapper.appendChild(input);

    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'pw-toggle';
    button.setAttribute('aria-label', SHOW);
    button.setAttribute('aria-pressed', 'false');
    if (input.id) button.setAttribute('aria-controls', input.id);
    button.innerHTML = '<i class="bi bi-eye" aria-hidden="true"></i>';
    wrapper.appendChild(button);

    button.addEventListener('click', () => {
        const visible = input.type === 'password';
        input.type = visible ? 'text' : 'password';
        button.setAttribute('aria-label', visible ? HIDE : SHOW);
        button.setAttribute('aria-pressed', String(visible));
        button.title = visible ? HIDE : SHOW;
        button.firstElementChild.className = visible ? 'bi bi-eye-slash' : 'bi bi-eye';
        input.focus({ preventScroll: true });
    });

    // Al enviar el formulario la contraseña vuelve a ocultarse.
    input.form?.addEventListener('submit', () => { input.type = 'password'; });
}

export function enhancePasswordFields(root = document) {
    root.querySelectorAll('input[type="password"]').forEach(enhance);
}

enhancePasswordFields();
