import 'bootstrap';
import './password-toggle';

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
