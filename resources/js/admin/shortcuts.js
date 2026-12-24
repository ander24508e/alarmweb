// Atajos de teclado y paleta de comandos (Ctrl + K).
//   Ctrl/⌘ + K   paleta de comandos        ?   ayuda de atajos
//   /            buscar en el listado       N   crear registro
//   G + R/A/P/M/C ir a un módulo            [   expandir o contraer el menú
import { Modal, Offcanvas } from 'bootstrap';
import { isTyping, normalize } from './utils';

const palette = document.querySelector('[data-adm-palette]');
const paletteInput = palette?.querySelector('[data-adm-palette-input]');
const paletteItems = palette ? Array.from(palette.querySelectorAll('[data-adm-palette-item]')) : [];
const paletteEmpty = palette?.querySelector('[data-adm-palette-empty]');
const help = document.getElementById('admShortcutsHelp');

// ---- Paleta de comandos -------------------------------------------------

let activeIndex = 0;

const visibleItems = () => paletteItems.filter((item) => !item.closest('li').hidden);

const highlight = (index) => {
    const items = visibleItems();
    if (!items.length) return;
    activeIndex = (index + items.length) % items.length;
    items.forEach((item, position) => {
        const active = position === activeIndex;
        item.classList.toggle('is-active', active);
        item.setAttribute('aria-selected', String(active));
        if (active) {
            item.scrollIntoView({ block: 'nearest' });
            paletteInput?.setAttribute('aria-activedescendant', item.id);
        }
    });
};

const filterPalette = () => {
    const terms = normalize(paletteInput.value.trim()).split(/\s+/).filter(Boolean);
    paletteItems.forEach((item) => {
        const haystack = normalize(`${item.textContent} ${item.dataset.keywords || ''}`);
        item.closest('li').hidden = !terms.every((term) => haystack.includes(term));
    });
    // Ocultar los títulos de grupo sin resultados.
    palette.querySelectorAll('.adm-cmd-group').forEach((group) => {
        let next = group.nextElementSibling;
        let hasVisible = false;
        while (next && !next.classList.contains('adm-cmd-group')) {
            if (!next.hidden) hasVisible = true;
            next = next.nextElementSibling;
        }
        group.hidden = !hasVisible;
    });
    if (paletteEmpty) paletteEmpty.hidden = visibleItems().length > 0;
    highlight(0);
};

if (palette && paletteInput) {
    paletteItems.forEach((item, index) => { item.id = `adm-cmd-${index}`; });
    paletteInput.setAttribute('role', 'combobox');
    paletteInput.setAttribute('aria-expanded', 'true');

    palette.addEventListener('shown.bs.modal', () => {
        paletteInput.value = '';
        filterPalette();
        paletteInput.focus();
    });
    paletteInput.addEventListener('input', filterPalette);
    paletteInput.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowDown') { event.preventDefault(); highlight(activeIndex + 1); }
        if (event.key === 'ArrowUp') { event.preventDefault(); highlight(activeIndex - 1); }
        if (event.key === 'Enter') {
            event.preventDefault();
            visibleItems()[activeIndex]?.click();
        }
    });
}

const openPalette = () => palette && Modal.getOrCreateInstance(palette).show();

// ---- Atajos globales ----------------------------------------------------

const moduleKeys = {};
document.querySelectorAll('[data-adm-module-key]').forEach((link) => {
    moduleKeys[link.dataset.admModuleKey] = link.href;
});

let pendingG = null;
let pendingIndicator = null;

const clearPending = () => {
    clearTimeout(pendingG);
    pendingG = null;
    pendingIndicator?.remove();
    pendingIndicator = null;
};

document.addEventListener('keydown', (event) => {
    // Ctrl/⌘ + K funciona incluso escribiendo.
    if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
        event.preventDefault();
        openPalette();
        return;
    }

    if (event.key === 'Escape') {
        clearPending();
        const openCanvas = document.querySelector('.offcanvas.show');
        if (openCanvas) Offcanvas.getInstance(openCanvas)?.hide();
        if (isTyping(event.target) && event.target.matches('[data-adm-search]') && event.target.value) {
            event.target.value = '';
            event.target.dispatchEvent(new Event('input', { bubbles: true }));
        }
        return;
    }

    if (event.defaultPrevented || event.ctrlKey || event.metaKey || event.altKey) return;
    if (isTyping(event.target) || document.querySelector('.modal.show')) return;

    const key = event.key.toLowerCase();

    if (pendingG) {
        const destination = moduleKeys[key];
        clearPending();
        if (destination) {
            event.preventDefault();
            window.location.assign(destination);
        }
        return;
    }

    if (key === 'g') {
        pendingG = setTimeout(clearPending, 1500);
        pendingIndicator = document.createElement('div');
        pendingIndicator.className = 'adm-key-pending';
        pendingIndicator.setAttribute('role', 'status');
        pendingIndicator.textContent = 'Ir a… R Resumen · A Alarmas · P Publicaciones · M Recursos · S Soporte · C Configuración · U Acceso';
        document.body.append(pendingIndicator);
        return;
    }

    if (event.key === '?') {
        event.preventDefault();
        if (help) Modal.getOrCreateInstance(help).show();
    } else if (event.key === '/') {
        const search = document.querySelector('[data-adm-search]');
        if (search) {
            event.preventDefault();
            search.focus();
            search.select();
        }
    } else if (key === 'n') {
        const create = document.querySelector('[data-shortcut="create"]');
        if (create) {
            event.preventDefault();
            create.click();
        }
    } else if (key === 'f') {
        const filters = document.querySelector('[data-adm-filter-toggle]');
        if (filters) {
            event.preventDefault();
            filters.click();
        }
    } else if (event.key === '[') {
        document.querySelector('[data-adm-sidebar-toggle]')?.click();
    }
});
