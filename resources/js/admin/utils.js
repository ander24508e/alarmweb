// Utilidades compartidas del panel.

export const prefersReducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/** ¿El usuario está escribiendo en un campo? (los atajos de una tecla no deben activarse) */
export const isTyping = (element) => Boolean(element?.closest?.('input, textarea, select, [contenteditable=""], [contenteditable="true"]'));

/** Marcado de carga para consultas reales (coincide con <x-admin.skeleton>). */
export const skeletonMarkup = (variant = 'list', rows = 5) => {
    if (variant === 'detail') {
        return '<div class="adm-skeleton adm-skeleton-detail" aria-hidden="true"><span class="adm-skel adm-skel-media"></span><span class="adm-skel adm-skel-title"></span><span class="adm-skel adm-skel-line"></span><span class="adm-skel adm-skel-line short"></span></div><span class="visually-hidden">Cargando…</span>';
    }
    return `<div class="adm-skeleton" aria-hidden="true">${'<span class="adm-skel adm-skel-row"></span>'.repeat(rows)}</div><span class="visually-hidden">Cargando…</span>`;
};

export const csrfToken = () => document.querySelector('input[name="_token"]')?.value ?? '';

/** Normaliza texto para búsquedas sin tildes ni mayúsculas. */
export const normalize = (value) => String(value).toLocaleLowerCase('es').normalize('NFD').replace(/[\u0300-\u036f]/g, '');
