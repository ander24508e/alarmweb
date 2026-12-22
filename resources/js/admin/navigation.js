// Navegación del panel: menú lateral expandible y submenú horizontal.

const STORAGE_KEY = 'adm.sidebar';
const root = document.documentElement;

const sidebarToggle = document.querySelector('[data-adm-sidebar-toggle]');

const applySidebarState = (expanded) => {
    root.classList.toggle('adm-sidebar-expanded', expanded);

    if (!sidebarToggle) return;
    sidebarToggle.setAttribute('aria-expanded', String(expanded));
    sidebarToggle.dataset.label = expanded ? 'Contraer menú' : 'Expandir menú';
    const text = sidebarToggle.querySelector('.adm-sidebar-text');
    if (text) text.textContent = expanded ? 'Contraer menú' : 'Expandir menú';
};

applySidebarState(root.classList.contains('adm-sidebar-expanded'));

sidebarToggle?.addEventListener('click', () => {
    const expanded = !root.classList.contains('adm-sidebar-expanded');
    applySidebarState(expanded);
    try {
        localStorage.setItem(STORAGE_KEY, expanded ? 'expanded' : 'collapsed');
    } catch {
        // Sin almacenamiento local: el estado dura solo esta página.
    }
});

// En pantallas angostas el submenú se desplaza: mantener visible la sección activa.
const activeSubmenuLink = document.querySelector('.adm-submenu-link.active');
const submenu = activeSubmenuLink?.closest('.adm-submenu');

if (submenu && submenu.scrollWidth > submenu.clientWidth) {
    submenu.scrollLeft = activeSubmenuLink.offsetLeft - (submenu.clientWidth - activeSubmenuLink.offsetWidth) / 2;
}
