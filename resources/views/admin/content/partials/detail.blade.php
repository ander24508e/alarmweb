{{-- Detalle del registro seleccionado. Se carga sin abandonar el listado (ruta admin.content.show). --}}
@php
    $tz = 'America/Guayaquil';
    $url = fn (?string $path) => $path ? \Illuminate\Support\Facades\Storage::disk('public')->url($path) : null;
    $type = $contentType->value;
    $statusLabel = $contentType->statuses()[$item->status] ?? $item->status;
    $publicUrl = $item->publicUrl();
    $isVisible = $item->isPubliclyVisible();
    $editUrl = route('admin.content.edit', ['type' => $type, 'id' => $item->id]).($backQuery !== '' ? '?back='.urlencode($backQuery) : '');
    $date = fn ($value) => $value?->timezone($tz)->format('d/m/Y H:i');
@endphp
<article class="adm-detail-card" data-adm-detail-item="{{ $item->id }}">
    <header class="adm-detail-head">
        <p class="eyebrow mb-1">{{ $contentType->singularLabel() }}</p>
        <h2 class="adm-detail-title">{{ $item->title }}</h2>
        <x-admin.status-badge :status="$item->status" :label="$statusLabel" :trashed="$item->trashed()" :demo="$item->is_demo" />
        @if ($item->is_featured)<span class="adm-status adm-status-accent"><i class="bi bi-star-fill" aria-hidden="true"></i> Destacado</span>@endif
    </header>

    {{-- Imagen o documento --}}
    @if ($type === 'documents')
        <div class="adm-detail-doc">
            <i class="bi bi-file-earmark-pdf" aria-hidden="true"></i>
            <div>
                <strong>Documento PDF</strong>
                @if ($item->document_path)
                    <span><a href="{{ $url($item->document_path) }}" target="_blank" rel="noopener noreferrer">Previsualizar</a> · <a href="{{ $url($item->document_path) }}" download>Descargar</a></span>
                @else
                    <span class="text-danger">Sin archivo cargado</span>
                @endif
            </div>
        </div>
    @elseif ($item->image_path)
        <a class="adm-detail-media {{ in_array($type, ['gallery', 'banners'], true) ? 'is-large' : '' }}" href="{{ $url($item->image_path) }}" target="_blank" rel="noopener noreferrer" title="Ver imagen completa">
            <img src="{{ $url($item->image_path) }}" alt="{{ $item->image_alt ?? '' }}" loading="lazy">
        </a>
    @elseif (in_array($type, ['gallery', 'banners', 'news', 'campaigns'], true))
        <div class="adm-detail-media is-empty"><i class="bi bi-image" aria-hidden="true"></i><span>Sin imagen</span></div>
    @endif

    {{-- Texto --}}
    @if ($type === 'faqs')
        <section class="adm-detail-section">
            <h3>Respuesta</h3>
            <p class="adm-detail-text">{{ $item->body ?: 'Sin respuesta registrada.' }}</p>
        </section>
    @elseif ($item->excerpt || $item->body)
        <section class="adm-detail-section">
            <h3>{{ $item->excerpt ? 'Resumen' : 'Contenido' }}</h3>
            <p class="adm-detail-text">{{ $item->excerpt ?: \Illuminate\Support\Str::limit($item->body, 420) }}</p>
        </section>
    @endif

    {{-- Datos propios de cada tipo --}}
    @if ($type === 'trainings')
        <section class="adm-detail-section">
            <h3>Capacitación</h3>
            <dl class="adm-dl">
                <div><dt>Inicio</dt><dd>{{ $date($item->starts_at) ?? 'Sin fecha' }}</dd></div>
                <div><dt>Fin</dt><dd>{{ $date($item->ends_at) ?? 'Sin fecha' }}</dd></div>
                <div><dt>Lugar</dt><dd>{{ $item->location ?: '—' }}</dd></div>
                <div><dt>Dirección</dt><dd>{{ $item->address ?: '—' }}</dd></div>
                <div><dt>Público</dt><dd>{{ $item->audience ?: '—' }}</dd></div>
                <div><dt>Cupos</dt><dd>{{ $item->capacity ?: 'Sin límite' }}</dd></div>
                <div class="is-wide"><dt>Prerregistro</dt><dd>@if ($item->registration_url)<a href="{{ $item->registration_url }}" target="_blank" rel="noopener noreferrer">{{ $item->registration_url }}</a>@else — @endif</dd></div>
            </dl>
        </section>
    @elseif ($type === 'pages' && $item->slug === 'alerta-global')
        <section class="adm-detail-section">
            <h3>Alerta Global</h3>
            <dl class="adm-dl">
                <div><dt>Android</dt><dd>{{ ($item->meta['android_url'] ?? null) ? 'Configurado' : 'Pendiente' }}</dd></div>
                <div><dt>iOS</dt><dd>{{ ($item->meta['ios_url'] ?? null) ? 'Configurado' : 'Pendiente' }}</dd></div>
                <div><dt>QR</dt><dd>{{ ($item->meta['qr_path'] ?? null) ? 'Cargado' : 'Pendiente' }}</dd></div>
            </dl>
        </section>
    @endif

    <section class="adm-detail-section">
        <h3>Publicación</h3>
        <dl class="adm-dl">
            <div class="is-wide"><dt>Dirección pública</dt><dd>@if ($publicUrl)<code>{{ parse_url($publicUrl, PHP_URL_PATH) ?: '/' }}</code>@else — @endif</dd></div>
            <div><dt>Publicación</dt><dd>{{ $date($item->published_at) ?? 'Sin programar' }}</dd></div>
            <div><dt>Actualizado</dt><dd>{{ $date($item->updated_at) }}</dd></div>
            @if (in_array($type, ['banners', 'gallery', 'faqs', 'pages'], true))<div><dt>Orden</dt><dd>{{ $item->sort_order }}</dd></div>@endif
            @if ($item->category)<div><dt>Categoría</dt><dd>{{ $item->category }}</dd></div>@endif
            @if ($item->trashed())<div><dt>En papelera desde</dt><dd>{{ $date($item->deleted_at) }}</dd></div>@endif
        </dl>
    </section>

    <footer class="adm-detail-actions">
        @if ($item->trashed())
            @can('content.delete')
            <form method="POST" action="{{ route('admin.content.restore', ['type' => $type, 'id' => $item->id]) }}">
                @csrf @method('PUT')
                <button class="btn btn-institutional" type="submit"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i> Restaurar</button>
            </form>
            @endcan
        @else
            @can('content.update')
            <a class="btn btn-institutional" href="{{ $editUrl }}" data-detail-edit><i class="bi bi-pencil-square" aria-hidden="true"></i> Editar</a>
            @endcan
            @if ($publicUrl && $isVisible)
                <a class="btn btn-outline-secondary" href="{{ $publicUrl }}" target="_blank" rel="noopener noreferrer"><i class="bi bi-eye" aria-hidden="true"></i> Vista previa</a>
            @elseif ($publicUrl)
                <span class="btn btn-outline-secondary disabled" aria-disabled="true" title="Solo el contenido publicado se ve en el portal"><i class="bi bi-eye-slash" aria-hidden="true"></i> No publicado</span>
            @endif
            @can('content.delete')
            <form method="POST" action="{{ route('admin.content.destroy', ['type' => $type, 'id' => $item->id]) }}" class="ms-auto" data-confirm="«{{ $item->title }}» se enviará a la papelera. Podrás restaurarlo después." data-confirm-title="¿Enviar a la papelera?" data-confirm-button="Enviar a la papelera">
                @csrf @method('DELETE')
                <button class="btn btn-outline-danger" type="submit"><i class="bi bi-trash3" aria-hidden="true"></i> Eliminar</button>
            </form>
            @endcan
        @endif
    </footer>
</article>
