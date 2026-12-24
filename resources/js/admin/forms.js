// Formularios del panel: pestañas, validación por pestaña, resúmenes y vistas previas.
import { Tab } from 'bootstrap';

const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const themeInputs = document.querySelectorAll('[data-theme-color]');
const themePreview = document.querySelector('[data-theme-preview]');

const updateThemePreview = (input) => {
    const color = input.value;
    const key = input.dataset.themeColor;

    const label = input.parentElement?.querySelector('code');
    if (label) label.textContent = color.toUpperCase();

    if (themePreview) {
        themePreview.style.setProperty(`--institutional-${key}`, color);
    }
};

themeInputs.forEach((input) => {
    input.addEventListener('input', () => updateThemePreview(input));
    updateThemePreview(input);
});

document.querySelector('[data-theme-reset]')?.addEventListener('click', () => {
    themeInputs.forEach((input) => {
        input.value = input.dataset.default;
        updateThemePreview(input);
    });
});

document.querySelectorAll('[data-tab-layout]').forEach((layout) => {
    layout.addEventListener('shown.bs.tab', (event) => {
        const trigger = event.target;
        const tabKey = trigger.dataset.tabKey;
        const targetSelector = trigger.dataset.bsTarget;
        const activePane = targetSelector ? layout.querySelector(targetSelector) : null;

        if (!tabKey) return;

        layout.querySelectorAll('form').forEach((form) => {
            const formPane = form.closest('.tab-pane');
            if (!formPane || formPane === activePane) {
                const activeTabInput = form.querySelector('[data-active-tab-input]');
                if (activeTabInput) activeTabInput.value = tabKey;
            }
        });

        const queryKey = layout.dataset.tabQuery;
        if (queryKey) {
            const url = new URL(window.location.href);
            url.searchParams.set(queryKey, tabKey);
            window.history.replaceState({}, '', url);

            activePane?.querySelectorAll('.pagination a[href]').forEach((link) => {
                const linkUrl = new URL(link.href, window.location.href);
                linkUrl.searchParams.set(queryKey, tabKey);
                link.href = linkUrl.toString();
            });
        }
    });
});

document.querySelectorAll('[data-tabbed-form]').forEach((form) => {
    form.noValidate = true;
    form.addEventListener('submit', (event) => {
        const invalidField = Array.from(form.elements).find((field) => field.willValidate && !field.validity.valid);
        if (!invalidField) return;

        event.preventDefault();
        const pane = invalidField.closest('.tab-pane');
        const layout = pane?.closest('[data-tab-layout]');
        const trigger = pane && layout
            ? layout.querySelector(`[data-bs-target="#${pane.id}"]`)
            : null;

        const focusInvalidField = () => {
            invalidField.focus({ preventScroll: true });
            invalidField.reportValidity();
            invalidField.scrollIntoView({ block: 'center', behavior: prefersReducedMotion ? 'auto' : 'smooth' });
        };

        if (trigger && !trigger.classList.contains('active')) {
            trigger.addEventListener('shown.bs.tab', focusInvalidField, { once: true });
            Tab.getOrCreateInstance(trigger).show();
            return;
        }

        focusInvalidField();
    });
});

document.querySelectorAll('[data-summary-field]').forEach((field) => {
    const summaryTargets = document.querySelectorAll(`[data-summary-value="${field.dataset.summaryField}"]`);
    const emptyLabel = field.dataset.summaryEmpty || 'Sin configurar';
    const updateSummary = () => {
        const value = field.value.trim() || emptyLabel;
        summaryTargets.forEach((target) => { target.textContent = value; });
    };

    field.addEventListener('input', updateSummary);
    field.addEventListener('change', updateSummary);
    updateSummary();
});

const settingsLogoFile = document.querySelector('[data-settings-logo-file]');
const settingsLogoPreview = document.querySelector('[data-settings-logo-preview]');

settingsLogoFile?.addEventListener('change', () => {
    const file = settingsLogoFile.files?.[0];
    if (!file || !settingsLogoPreview) return;

    const reader = new FileReader();
    reader.addEventListener('load', () => {
        let image = settingsLogoPreview.querySelector('img');
        if (!image) {
            image = document.createElement('img');
            settingsLogoPreview.replaceChildren(image);
        }
        image.src = String(reader.result);
        image.alt = document.querySelector('#logo_alt')?.value || 'Vista previa del logotipo';
    });
    reader.readAsDataURL(file);
});

const verificationInput = document.querySelector('[data-contact-verified]');
const verificationBadge = document.querySelector('[data-contact-verification]');
const updateVerificationBadge = () => {
    if (!verificationBadge) return;
    verificationBadge.classList.toggle('text-bg-success', verificationInput.checked);
    verificationBadge.classList.toggle('text-bg-secondary', !verificationInput.checked);
    verificationBadge.textContent = verificationInput.checked ? 'Contacto confirmado' : 'Contacto pendiente de confirmación';
};

verificationInput?.addEventListener('change', updateVerificationBadge);
if (verificationInput) updateVerificationBadge();

document.querySelectorAll('[data-content-preview-field]').forEach((field) => {
    const preview = document.querySelector(`[data-content-preview-${field.dataset.contentPreviewField}]`);
    if (!preview) return;

    const emptyLabels = {
        title: 'Sin título',
        excerpt: 'El resumen del contenido aparecerá aquí.',
        slug: 'pendiente',
    };
    const updatePreview = () => {
        preview.textContent = field.value.trim() || emptyLabels[field.dataset.contentPreviewField];
    };

    field.addEventListener('input', updatePreview);
    field.addEventListener('change', updatePreview);
});

const contentStatusInput = document.querySelector('[data-content-preview-status-input]');
const contentStatusPreview = document.querySelector('[data-content-preview-status]');

contentStatusInput?.addEventListener('change', () => {
    if (!contentStatusPreview) return;
    const statusStyles = {
        draft: 'secondary',
        published: 'success',
        archived: 'dark',
        cancelled: 'danger',
        completed: 'primary',
        rescheduled: 'warning',
    };
    contentStatusPreview.textContent = contentStatusInput.selectedOptions[0]?.textContent || contentStatusInput.value;
    contentStatusPreview.className = `badge rounded-pill text-bg-${statusStyles[contentStatusInput.value] || 'secondary'}`;
});

const contentPreviewFile = document.querySelector('[data-content-preview-file]');
const contentPreviewImageWrap = document.querySelector('[data-content-preview-image-wrap]');

contentPreviewFile?.addEventListener('change', () => {
    const file = contentPreviewFile.files?.[0];
    if (!file || !contentPreviewImageWrap) return;

    const reader = new FileReader();
    reader.addEventListener('load', () => {
        let image = contentPreviewImageWrap.querySelector('img');
        if (!image) {
            image = document.createElement('img');
            image.alt = '';
            contentPreviewImageWrap.replaceChildren(image);
        }
        image.src = String(reader.result);
    });
    reader.readAsDataURL(file);
});

// Filtros que recargan la página (multimedia, enlaces): envío automático.
document.querySelectorAll('form[data-adm-autosubmit]').forEach((form) => {
    let debounce;
    const submit = (refocus) => {
        try { if (refocus) sessionStorage.setItem('adm.refocus', '1'); } catch { /* sin almacenamiento */ }
        form.requestSubmit();
    };
    form.addEventListener('change', (event) => { if (event.target.matches('select')) submit(false); });
    // Selectores del panel de filtros (fuera del formulario, ver filters.js).
    form.addEventListener('adm:filters-change', () => submit(false));
    form.addEventListener('input', (event) => {
        if (!event.target.matches('[data-adm-search]')) return;
        clearTimeout(debounce);
        debounce = setTimeout(() => submit(true), 500);
    });

    // Tras recargar, devolver el foco al buscador con el cursor al final.
    try {
        if (sessionStorage.getItem('adm.refocus')) {
            sessionStorage.removeItem('adm.refocus');
            const search = form.querySelector('[data-adm-search]');
            search?.focus();
            search?.setSelectionRange(search.value.length, search.value.length);
        }
    } catch { /* sin almacenamiento */ }
});

// Configuración → Contacto: vista previa del mapa de Google Maps al pegar
// el <iframe> o su enlace. Misma regla que SiteSetting::extractMapEmbed().
const mapInput = document.querySelector('[data-map-embed-input]');

if (mapInput) {
    const preview = document.querySelector('[data-map-embed-preview]');
    const error = document.querySelector('[data-map-embed-error]');

    const extractMapEmbed = (raw) => {
        let value = raw.trim();
        if (!value) return null;
        const match = value.match(/\bsrc\s*=\s*(["'])(.*?)\1/is);
        if (match) value = match[2];
        const textarea = document.createElement('textarea');
        textarea.innerHTML = value;
        value = textarea.value.trim();
        try {
            const url = new URL(value);
            const hostOk = ['www.google.com', 'google.com', 'maps.google.com'].includes(url.hostname.toLowerCase());
            if (url.protocol !== 'https:' || !hostOk || !url.pathname.startsWith('/maps/embed') || url.username || url.password) return null;
            return url.href;
        } catch {
            return null;
        }
    };

    let current = preview?.querySelector('iframe')?.src ?? null;

    const updatePreview = () => {
        const src = extractMapEmbed(mapInput.value);
        const invalid = mapInput.value.trim() !== '' && src === null;
        if (error) error.hidden = !invalid;
        if (!preview) return;
        preview.hidden = src === null;
        if (src === null || src === current) return;
        current = src;
        const frame = document.createElement('iframe');
        frame.src = src;
        frame.title = 'Vista previa del mapa';
        frame.loading = 'lazy';
        frame.referrerPolicy = 'strict-origin-when-cross-origin';
        frame.allowFullscreen = true;
        preview.replaceChildren(frame);
    };

    mapInput.addEventListener('input', updatePreview);
}
