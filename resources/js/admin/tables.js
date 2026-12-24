// Listados interactivos: selección de filas, panel de detalle sin abandonar
// el listado, búsqueda y filtros dinámicos, ordenamiento y paginación.
//
// Marcado esperado:
//   [data-adm-split]            contenedor listado + detalle
//   [data-adm-list]             listado (se reemplaza completo en cada consulta)
//   [data-adm-row]              fila seleccionable con data-detail-url y data-edit-url
//   [data-adm-detail]           panel de detalle (offcanvas en pantallas < xl)
//   [data-adm-filters]          formulario GET de la barra de herramientas
import { Offcanvas } from 'bootstrap';
import { skeletonMarkup, isTyping } from './utils';
import { enhanceConfirmations } from './feedback';

const split = document.querySelector('[data-adm-split]');

if (split) {
    const listContainer = split.querySelector('.adm-split-main');
    const detail = split.querySelector('[data-adm-detail]');
    const detailBody = detail?.querySelector('[data-adm-detail-body]');
    const filters = document.querySelector('[data-adm-filters]');
    const desktop = window.matchMedia('(min-width: 1200px)');
    const cache = new Map();
    const splitKey = `adm.split.${split.dataset.admSplit}`;
    let detailRequest = null;
    let listRequest = null;

    const rows = () => Array.from(listContainer.querySelectorAll('[data-adm-row]'));
    const selectedRow = () => listContainer.querySelector('[data-adm-row].is-selected');

    const setUrlParam = (name, value) => {
        const url = new URL(window.location.href);
        if (value) url.searchParams.set(name, value); else url.searchParams.delete(name);
        window.history.replaceState(window.history.state, '', url);
    };

    const openDetailOnMobile = () => {
        if (!detail || desktop.matches) return;
        Offcanvas.getOrCreateInstance(detail).show();
    };

    // ---- Selección y detalle ------------------------------------------

    const loadDetail = async (row) => {
        const url = row.dataset.detailUrl;
        if (!url || !detailBody) return;

        detailRequest?.abort();
        detailRequest = new AbortController();

        if (cache.has(url)) {
            detailBody.innerHTML = cache.get(url);
            enhanceConfirmations(detailBody);
            return;
        }

        const timer = setTimeout(() => { detailBody.innerHTML = skeletonMarkup('detail'); }, 120);
        try {
            const response = await fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html' },
                signal: detailRequest.signal,
            });
            if (!response.ok) throw new Error(String(response.status));
            const html = await response.text();
            cache.set(url, html);
            detailBody.innerHTML = html;
            enhanceConfirmations(detailBody);
        } catch (error) {
            if (error.name === 'AbortError') return;
            detailBody.innerHTML = '<div class="adm-empty"><span class="adm-empty-icon"><i class="bi bi-wifi-off"></i></span><p class="adm-empty-title">No se pudo cargar el detalle</p><p class="adm-empty-text">Revisa la conexión e inténtalo de nuevo.</p></div>';
        } finally {
            clearTimeout(timer);
        }
    };

    const select = (row, { focus = false, open = true } = {}) => {
        if (!row) return;
        rows().forEach((other) => {
            other.classList.toggle('is-selected', other === row);
            if (other === row) other.setAttribute('aria-current', 'true'); else other.removeAttribute('aria-current');
        });
        setUrlParam('sel', row.dataset.admRow);
        if (focus) row.querySelector('.adm-row-link')?.focus({ preventScroll: true });
        row.scrollIntoView({ block: 'nearest' });
        loadDetail(row);
        if (open) openDetailOnMobile();
    };

    listContainer.addEventListener('click', (event) => {
        const row = event.target.closest('[data-adm-row]');
        if (!row) return;
        // Otros controles dentro de la fila conservan su comportamiento.
        if (event.target.closest('button, input, select, form, a:not(.adm-row-link)')) return;
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.button === 1) return;
        event.preventDefault();
        select(row);
    });

    listContainer.addEventListener('dblclick', (event) => {
        const row = event.target.closest('[data-adm-row]');
        if (row?.dataset.editUrl) window.location.assign(row.dataset.editUrl);
    });

    // Navegación con teclado: ↑ ↓ (o J K) y Enter (o E) para editar.
    document.addEventListener('keydown', (event) => {
        if (event.defaultPrevented || event.ctrlKey || event.metaKey || event.altKey) return;
        if (isTyping(event.target) || document.querySelector('.modal.show')) return;

        const all = rows();
        if (!all.length) return;
        const current = selectedRow();
        const index = current ? all.indexOf(current) : -1;

        if (['ArrowDown', 'j', 'J'].includes(event.key)) {
            event.preventDefault();
            select(all[Math.min(index + 1, all.length - 1)], { focus: true, open: false });
        } else if (['ArrowUp', 'k', 'K'].includes(event.key)) {
            event.preventDefault();
            select(all[Math.max(index - 1, 0)], { focus: true, open: false });
        } else if ((event.key === 'Enter' || event.key === 'e' || event.key === 'E') && current?.dataset.editUrl) {
            if (event.key === 'Enter' && event.target.closest('a, button') && !event.target.closest('.adm-row-link')) return;
            event.preventDefault();
            window.location.assign(current.dataset.editUrl);
        }
    });

    // ---- Ampliar la tabla (ocultar detalle) --------------------------

    const applyExpanded = (expanded) => {
        split.classList.toggle('is-expanded', expanded);
        split.querySelectorAll('[data-adm-split-toggle]').forEach((button) => {
            button.setAttribute('aria-pressed', String(expanded));
            button.title = expanded ? 'Mostrar el detalle' : 'Ampliar la tabla (ocultar el detalle)';
            button.querySelector('i')?.classList.replace(expanded ? 'bi-arrows-angle-expand' : 'bi-arrows-angle-contract', expanded ? 'bi-arrows-angle-contract' : 'bi-arrows-angle-expand');
        });
    };

    try { applyExpanded(localStorage.getItem(splitKey) === 'expanded'); } catch { /* sin almacenamiento */ }

    listContainer.addEventListener('click', (event) => {
        if (!event.target.closest('[data-adm-split-toggle]')) return;
        const expanded = !split.classList.contains('is-expanded');
        applyExpanded(expanded);
        try { localStorage.setItem(splitKey, expanded ? 'expanded' : 'split'); } catch { /* sin almacenamiento */ }
    });

    // ---- Consultas dinámicas del listado -----------------------------

    const loadList = async (url, { push = true } = {}) => {
        const list = listContainer.querySelector('[data-adm-list]');
        listRequest?.abort();
        listRequest = new AbortController();
        list?.classList.add('is-loading');
        list?.setAttribute('aria-busy', 'true');

        try {
            const response = await fetch(url, {
                headers: { 'X-Admin-Partial': 'list', 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html' },
                signal: listRequest.signal,
            });
            if (!response.ok) throw new Error(String(response.status));
            listContainer.innerHTML = await response.text();
            try { applyExpanded(localStorage.getItem(splitKey) === 'expanded'); } catch { /* sin almacenamiento */ }

            const target = new URL(url, window.location.href);
            const keepSelection = new URL(window.location.href).searchParams.get('sel');
            if (push) window.history.pushState({ admList: true }, '', target);

            const preferred = listContainer.querySelector(`[data-adm-row="${CSS.escape(keepSelection || '')}"]`) || rows()[0];
            if (preferred && desktop.matches) select(preferred, { open: false });
            else if (preferred) preferred.classList.add('is-selected');
        } catch (error) {
            if (error.name !== 'AbortError') window.location.assign(url);
        }
    };

    const filtersUrl = () => {
        const url = new URL(filters.action, window.location.href);
        new FormData(filters).forEach((value, key) => {
            const text = String(value).trim();
            if (text !== '') url.searchParams.set(key, text);
        });
        return url.toString();
    };

    if (filters) {
        let debounce;
        filters.addEventListener('input', (event) => {
            if (!event.target.matches('[data-adm-search]')) return;
            clearTimeout(debounce);
            debounce = setTimeout(() => loadList(filtersUrl()), 320);
        });
        filters.addEventListener('change', (event) => {
            if (event.target.matches('select')) loadList(filtersUrl());
        });
        // Selectores del panel de filtros (fuera del formulario, ver filters.js).
        filters.addEventListener('adm:filters-change', () => loadList(filtersUrl()));
        filters.addEventListener('submit', (event) => {
            event.preventDefault();
            clearTimeout(debounce);
            loadList(filtersUrl());
        });
    }

    // Ordenar, paginar y limpiar filtros sin recargar la página.
    listContainer.addEventListener('click', (event) => {
        const link = event.target.closest('[data-adm-list-link], [data-adm-pagination] a[href]');
        if (!link || event.ctrlKey || event.metaKey) return;
        event.preventDefault();
        loadList(link.href);
        if (link.matches('[data-adm-list-link]') && filters && new URL(link.href).search === '') filters.reset();
    });

    window.addEventListener('popstate', () => loadList(window.location.href, { push: false }));
}
