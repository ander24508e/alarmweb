// Enlaces cortos: selección con panel de detalle, QR generado en el
// navegador (paquete qrcode), copiar enlace y descargar el QR en PNG.
import QRCode from 'qrcode';
import { Offcanvas } from 'bootstrap';
import { isTyping } from './utils';

const container = document.querySelector('[data-adm-links]');
const panel = document.querySelector('[data-adm-link-panel]');
const canvas = panel?.querySelector('[data-adm-qr]');
let currentSlug = '';

const drawQr = async (url) => {
    if (!canvas) return;
    await QRCode.toCanvas(canvas, url, {
        width: 220,
        margin: 2,
        errorCorrectionLevel: 'M',
        color: { dark: '#000417', light: '#FFFFFF' },
    });
};

if (container && panel) {
    const rows = () => Array.from(container.querySelectorAll('[data-adm-link]'));
    const field = (name) => panel.querySelector(`[data-field="${name}"]`);
    const desktop = window.matchMedia('(min-width: 1200px)');

    const fill = (data) => {
        currentSlug = data.slug;
        field('slug').textContent = `/r/${data.slug}`;
        field('short').textContent = data.shortUrl;
        field('copy').dataset.admCopyValue = data.shortUrl;
        field('destination').textContent = data.destination;
        field('description').textContent = data.description || '—';
        field('updated').textContent = data.updated;
        // Sin permiso de editar o eliminar, esos botones no existen.
        const edit = field('edit');
        if (edit) edit.href = data.edit;
        field('open').href = data.shortUrl;
        const destroyForm = field('destroy-form');
        if (destroyForm) destroyForm.action = data.destroy;
        const uploaded = field('qr-uploaded');
        uploaded.hidden = !data.qr;
        if (data.qr) uploaded.href = data.qr;
        field('status').innerHTML = `<span class="adm-status-group"><span class="adm-status adm-status-${data.active ? 'success' : 'muted'}">${data.active ? 'Activo' : 'Pausado'}</span></span>`;
        drawQr(data.shortUrl);
        panel.classList.remove('adm-flash');
        void panel.offsetWidth;
        panel.classList.add('adm-flash');
    };

    const select = (row, { focus = false } = {}) => {
        rows().forEach((other) => {
            other.classList.toggle('is-selected', other === row);
            if (other === row) other.setAttribute('aria-current', 'true'); else other.removeAttribute('aria-current');
        });
        const data = JSON.parse(row.dataset.admLink);
        fill(data);
        const url = new URL(window.location.href);
        url.searchParams.set('sel', data.id);
        window.history.replaceState(null, '', url);
        if (focus) row.querySelector('.adm-row-link')?.focus({ preventScroll: true });
        const detail = document.getElementById('linkDetail');
        if (detail && !desktop.matches && !focus) Offcanvas.getOrCreateInstance(detail).show();
    };

    container.addEventListener('click', (event) => {
        const row = event.target.closest('[data-adm-link]');
        if (!row || event.ctrlKey || event.metaKey) return;
        event.preventDefault();
        select(row);
    });

    document.addEventListener('keydown', (event) => {
        if (isTyping(event.target) || document.querySelector('.modal.show') || event.ctrlKey || event.metaKey || event.altKey) return;
        const all = rows();
        if (!all.length) return;
        const index = all.findIndex((row) => row.classList.contains('is-selected'));
        if (['ArrowDown', 'j'].includes(event.key)) { event.preventDefault(); select(all[Math.min(index + 1, all.length - 1)], { focus: true }); }
        if (['ArrowUp', 'k'].includes(event.key)) { event.preventDefault(); select(all[Math.max(index - 1, 0)], { focus: true }); }
        if (['Enter', 'e'].includes(event.key) && index >= 0 && all[index].dataset.editUrl) { event.preventDefault(); window.location.assign(all[index].dataset.editUrl); }
    });

    const selected = container.querySelector('[data-adm-link].is-selected') ?? rows()[0];
    if (selected) {
        currentSlug = JSON.parse(selected.dataset.admLink).slug;
        drawQr(JSON.parse(selected.dataset.admLink).shortUrl);
    }

    panel.querySelector('[data-adm-qr-download]')?.addEventListener('click', () => {
        const link = document.createElement('a');
        link.download = `qr-${currentSlug || 'enlace'}.png`;
        link.href = canvas.toDataURL('image/png');
        link.click();
    });
}

// Vista previa de la ruta pública mientras se escribe el nombre corto.
const slugInput = document.querySelector('[data-adm-link-slug]');
const slugPreview = document.querySelector('[data-adm-link-preview]');
if (slugInput && slugPreview) {
    const base = slugPreview.textContent.replace(/\/r\/[^/]*$/, '/r/');
    slugInput.addEventListener('input', () => {
        slugPreview.textContent = base + (slugInput.value.trim() || 'este-nombre');
    });
}
