import 'bootstrap';
import { Tab } from 'bootstrap';

const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

if (!prefersReducedMotion && 'IntersectionObserver' in window) {
    const revealSelector = [
        '.public-page-heading .container',
        '.section-heading',
        '.content-card',
        '.service-card',
        '.community-band .container',
        '.transparency-callout',
        '.contact-band .container',
        '.contact-card',
        '.faq-item',
        '.public-article',
    ].join(',');
    const revealItems = document.querySelectorAll(revealSelector);

    if (revealItems.length) {
        document.documentElement.classList.add('motion-ready');

        const observer = new IntersectionObserver((entries, currentObserver) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    currentObserver.unobserve(entry.target);
                }
            });
        }, { rootMargin: '0px 0px -36px 0px', threshold: 0.08 });

        revealItems.forEach((item, index) => {
            item.dataset.reveal = '';
            item.style.setProperty('--reveal-delay', `${(index % 4) * 65}ms`);
            observer.observe(item);
        });
    }
}

const publicNavbar = document.querySelector('.public-navbar');

if (publicNavbar) {
    const updateNavbar = () => document.body.classList.toggle('nav-scrolled', window.scrollY > 12);
    window.addEventListener('scroll', updateNavbar, { passive: true });
    updateNavbar();
}

const backToTop = document.querySelector('[data-back-to-top]');

if (backToTop) {
    const updateBackToTop = () => {
        const visible = window.scrollY > 420;
        backToTop.classList.toggle('is-visible', visible);
        backToTop.setAttribute('aria-hidden', String(!visible));
        backToTop.tabIndex = visible ? 0 : -1;
    };

    window.addEventListener('scroll', updateBackToTop, { passive: true });
    updateBackToTop();
    backToTop.addEventListener('click', () => {
        window.scrollTo({ top: 0, behavior: prefersReducedMotion ? 'auto' : 'smooth' });
    });
}

const faqSearch = document.querySelector('[data-faq-search]');

if (faqSearch) {
    const faqItems = Array.from(document.querySelectorAll('[data-faq-item]'));
    const faqCount = document.querySelector('[data-faq-count]');
    const faqEmpty = document.querySelector('[data-faq-empty]');
    const normalize = (value) => value.toLocaleLowerCase('es').normalize('NFD').replace(/[\u0300-\u036f]/g, '');

    faqSearch.addEventListener('input', () => {
        const query = normalize(faqSearch.value.trim());
        let visibleCount = 0;

        faqItems.forEach((item) => {
            const matches = normalize(item.textContent || '').includes(query);
            item.hidden = !matches;
            visibleCount += matches ? 1 : 0;
        });

        if (faqCount) faqCount.textContent = `${visibleCount} ${visibleCount === 1 ? 'pregunta' : 'preguntas'}`;
        if (faqEmpty) faqEmpty.hidden = visibleCount > 0;
    });
}

const themeInputs = document.querySelectorAll('[data-theme-color]');
const themePreview = document.querySelector('[data-theme-preview]');

const updateThemePreview = (input) => {
    const color = input.value;
    const key = input.dataset.themeColor;
    document.documentElement.style.setProperty(`--institutional-${key}`, color);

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
