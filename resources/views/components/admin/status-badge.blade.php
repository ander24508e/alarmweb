{{-- Estado visual de un registro. Uso: <x-admin.status-badge :status="$item->status" :label="…" :trashed="…" :demo="…" /> --}}
@props(['status', 'label' => null, 'trashed' => false, 'demo' => false])
@php
    $tone = match ($status) {
        'published', 'completed', 'active', 'done' => 'success',
        'cancelled' => 'danger',
        'rescheduled', 'new' => 'warning',
        'archived', 'paused' => 'muted',
        default => 'draft',
    };
@endphp
<span {{ $attributes->class('adm-status-group') }}>
    @if ($trashed)
        <span class="adm-status adm-status-danger"><i class="bi bi-trash3" aria-hidden="true"></i> En papelera</span>
    @else
        <span class="adm-status adm-status-{{ $tone }}">{{ $label ?? $status }}</span>
    @endif
    @if ($demo)<span class="adm-status adm-status-demo" title="Contenido de demostración">Demo</span>@endif
</span>
