// Biblioteca multimedia: selección con panel de propiedades, vista de
// cuadrícula o lista, carga con arrastrar y soltar y barra de progreso.
import { Modal, Offcanvas } from 'bootstrap';
import { isTyping } from './utils';
import { notify, markClean } from './feedback';

const library = document.querySelector('[data-adm-media]');
const panel = document.querySelector('[data-adm-media-panel]');

// ---- Selección --------------------------------------------------------

if (library) {
    const items = () => Array.from(library.querySelectorAll('[data-adm-media-item]'));
    const desktop = window.matchMedia('(min-width: 1200px)');
    const field = (name) => panel?.querySelector(`[data-field="${name}"]`);

    const fill = (data) => {
        if (!panel) return;
        field('mime').textContent = data.mime;
        field('title-text').textContent = data.title;
        field('size').textContent = data.size;
        field('date').textContent = data.date;
        field('url').textContent = data.url;
        field('title').value = data.title;
        field('alt').value = data.alt;
        field('alt-group').hidden = !data.isImage;
        field('update-form').action = data.update;
        // Sin permiso de eliminar, el formulario no existe.
        const destroyForm = field('destroy-form');
        if (destroyForm) destroyForm.action = data.destroy;
        field('download').href = data.url;

        const preview = field('preview');
        preview.href = data.url;
        preview.replaceChildren();
        if (data.isImage) {
            const image = document.createElement('img');
            image.src = data.url;
            image.alt = data.alt;
            preview.append(image);
        } else {
            preview.innerHTML = '<span class="adm-detail-pdf"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> Abrir documento PDF</span>';
        }

        markClean(field('update-form'));
        panel.classList.remove('adm-flash');
        void panel.offsetWidth;
        panel.classList.add('adm-flash');
    };

    const select = (item, { focus = false } = {}) => {
        items().forEach((other) => {
            other.classList.toggle('is-selected', other === item);
            if (other === item) other.setAttribute('aria-current', 'true'); else other.removeAttribute('aria-current');
        });
        fill(JSON.parse(item.dataset.admMediaItem));
        const url = new URL(window.location.href);
        url.searchParams.set('sel', JSON.parse(item.dataset.admMediaItem).id);
        window.history.replaceState(null, '', url);
        if (focus) item.focus();
        const detail = document.getElementById('mediaDetail');
        if (detail && !desktop.matches) Offcanvas.getOrCreateInstance(detail).show();
    };

    library.addEventListener('click', (event) => {
        const item = event.target.closest('[data-adm-media-item]');
        if (!item || event.ctrlKey || event.metaKey || !panel) return;
        event.preventDefault();
        select(item);
    });

    // Flechas para recorrer los archivos.
    document.addEventListener('keydown', (event) => {
        if (isTyping(event.target) || document.querySelector('.modal.show') || event.ctrlKey || event.metaKey) return;
        const all = items();
        const index = all.findIndex((item) => item.classList.contains('is-selected'));
        if (['ArrowRight', 'ArrowDown', 'j'].includes(event.key) && all.length) {
            event.preventDefault();
            select(all[Math.min(index + 1, all.length - 1)], { focus: true });
        } else if (['ArrowLeft', 'ArrowUp', 'k'].includes(event.key) && all.length) {
            event.preventDefault();
            select(all[Math.max(index - 1, 0)], { focus: true });
        }
    });

    // Vista de cuadrícula o lista (se recuerda).
    const grid = library.querySelector('[data-adm-media-list]');
    const viewButtons = document.querySelectorAll('[data-adm-media-view]');
    const applyView = (view) => {
        grid?.classList.toggle('is-list', view === 'list');
        viewButtons.forEach((button) => {
            const active = button.dataset.admMediaView === view;
            button.classList.toggle('active', active);
            button.setAttribute('aria-pressed', String(active));
        });
    };
    let savedView = 'grid';
    try { savedView = localStorage.getItem('adm.media.view') || 'grid'; } catch { /* sin almacenamiento */ }
    applyView(savedView);
    viewButtons.forEach((button) => button.addEventListener('click', () => {
        applyView(button.dataset.admMediaView);
        try { localStorage.setItem('adm.media.view', button.dataset.admMediaView); } catch { /* sin almacenamiento */ }
    }));
}

// ---- Copiar dirección --------------------------------------------------

document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-adm-copy]');
    if (!button) return;
    const source = button.dataset.admCopyValue
        ?? button.closest('.adm-copy-row')?.querySelector('code, input')?.textContent
        ?? '';
    const text = source || button.closest('.adm-copy-row')?.querySelector('input')?.value || '';
    try {
        await navigator.clipboard.writeText(text.trim());
        notify('Dirección copiada al portapapeles.', 'info');
    } catch {
        notify('No se pudo copiar. Selecciona el texto y cópialo manualmente.', 'error');
    }
});

// ---- Carga con arrastrar y soltar y progreso -------------------------

const upload = document.querySelector('[data-adm-upload]');

if (upload) {
    const fileInput = upload.querySelector('input[type="file"]');
    const dropzone = upload.querySelector('[data-adm-dropzone]');
    const dropText = upload.querySelector('[data-adm-dropzone-text]');
    const progress = upload.querySelector('[data-adm-upload-progress]');
    const bar = progress.querySelector('.progress-bar');
    const status = upload.querySelector('[data-adm-upload-status]');
    const errorBox = upload.querySelector('[data-adm-upload-error]');
    const submit = upload.querySelector('[data-adm-upload-submit]');
    const titleInput = upload.querySelector('[name="title"]');
    const altInput = upload.querySelector('[name="alt_text"]');

    const describeFile = () => {
        const file = fileInput.files?.[0];
        dropzone.classList.toggle('has-file', Boolean(file));
        dropText.textContent = file ? `${file.name} · ${(file.size / 1048576).toFixed(1)} MB` : 'Arrastra un archivo aquí o haz clic para elegirlo';
        if (file && !titleInput.value) titleInput.value = file.name.replace(/\.[^.]+$/, '');
        altInput.required = Boolean(file?.type.startsWith('image/'));
    };

    fileInput.addEventListener('change', describeFile);
    ['dragenter', 'dragover'].forEach((type) => dropzone.addEventListener(type, (event) => {
        event.preventDefault();
        dropzone.classList.add('is-dragging');
    }));
    ['dragleave', 'drop'].forEach((type) => dropzone.addEventListener(type, () => dropzone.classList.remove('is-dragging')));
    dropzone.addEventListener('drop', (event) => {
        event.preventDefault();
        if (!event.dataTransfer?.files?.length) return;
        fileInput.files = event.dataTransfer.files;
        describeFile();
    });

    const showError = (message) => {
        errorBox.textContent = message;
        errorBox.hidden = false;
        progress.hidden = true;
        submit.disabled = false;
    };

    upload.addEventListener('submit', (event) => {
        event.preventDefault();
        errorBox.hidden = true;
        const file = fileInput.files?.[0];
        if (!file) return showError('Selecciona un archivo para subir.');
        if (file.size > 10 * 1048576) return showError('El archivo supera el máximo de 10 MB.');
        if (file.type.startsWith('image/') && !altInput.value.trim()) {
            altInput.focus();
            return showError('Escribe el texto alternativo de la imagen.');
        }

        const request = new XMLHttpRequest();
        request.open('POST', upload.action);
        request.setRequestHeader('Accept', 'application/json');
        request.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        request.upload.addEventListener('progress', (progressEvent) => {
            if (!progressEvent.lengthComputable) return;
            const percent = Math.round((progressEvent.loaded / progressEvent.total) * 100);
            bar.style.width = `${percent}%`;
            progress.querySelector('.progress').setAttribute('aria-valuenow', String(percent));
            status.textContent = percent < 100 ? `Subiendo… ${percent} %` : 'Procesando…';
        });
        request.addEventListener('load', () => {
            let body = {};
            try { body = JSON.parse(request.responseText || '{}'); } catch { /* respuesta no JSON */ }
            if (request.status === 201) {
                status.textContent = 'Archivo cargado.';
                window.location.assign(body.redirect || window.location.href);
                return;
            }
            const firstError = body.errors ? Object.values(body.errors).flat()[0] : null;
            showError(firstError || body.message || 'No se pudo cargar el archivo.');
        });
        request.addEventListener('error', () => showError('Error de conexión. Inténtalo de nuevo.'));

        progress.hidden = false;
        submit.disabled = true;
        bar.style.width = '0%';
        status.textContent = 'Subiendo… 0 %';
        request.send(new FormData(upload));
    });

    // Atajo desde la paleta de comandos: /admin/multimedia#subir
    if (window.location.hash === '#subir') {
        Modal.getOrCreateInstance(document.getElementById('mediaUpload')).show();
        window.history.replaceState(null, '', window.location.pathname + window.location.search);
    }
}
