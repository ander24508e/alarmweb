// Panel de filtros de la barra de herramientas: el botón «Filtros» lo baja
// o lo sube. Arranca cerrado y recuerda si se dejó abierto (el layout aplica
// la clase adm-filters-open en <html> antes de pintar, sin parpadeo).
// También actualiza el contador de filtros aplicados y «Limpiar filtros».

const STORAGE_KEY = 'adm.filters';
const OPEN_CLASS = 'adm-filters-open';
const root = document.documentElement;
const drawer = document.querySelector('[data-adm-filter-drawer]');
const toggles = Array.from(document.querySelectorAll('[data-adm-filter-toggle]'));

if (drawer && toggles.length) {
    const selects = Array.from(drawer.querySelectorAll('select[data-default]'));
    const clear = drawer.querySelector('[data-adm-filter-clear]');

    const isOpen = () => root.classList.contains(OPEN_CLASS);

    const paintState = () => {
        const open = isOpen();
        toggles.forEach((button) => {
            button.setAttribute('aria-expanded', String(open));
            button.classList.toggle('is-open', open);
        });
    };

    const setOpen = (open) => {
        root.classList.toggle(OPEN_CLASS, open);
        try { localStorage.setItem(STORAGE_KEY, open ? 'open' : 'closed'); } catch { /* sin almacenamiento */ }
        paintState();
    };

    const activeCount = () => selects.filter((select) => select.value !== select.dataset.default).length;

    const paintCount = () => {
        const count = activeCount();
        document.querySelectorAll('[data-adm-filter-count]').forEach((badge) => {
            badge.hidden = count === 0;
            badge.firstChild.textContent = String(count);
        });
        if (clear) clear.hidden = count === 0;
    };

    toggles.forEach((button) => button.addEventListener('click', () => setOpen(!isOpen())));

    // Los listados con recarga dinámica (Contenido) no recargan la página:
    // el contador se actualiza aquí.
    drawer.addEventListener('change', (event) => {
        if (event.target.matches('select[data-default]')) paintCount();
    });

    // «Limpiar filtros» restablece los selectores y deja que el formulario
    // vuelva a consultar como con cualquier otro cambio.
    clear?.addEventListener('click', (event) => {
        if (!selects.length) return;
        event.preventDefault();
        selects.forEach((select) => { select.value = select.dataset.default; });
        paintCount();
        selects[selects.length - 1].dispatchEvent(new Event('change', { bubbles: true }));
    });

    paintState();
}
