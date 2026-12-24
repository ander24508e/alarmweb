{{-- Título de la página en la barra superior, a la izquierda del buscador.
     Se usa dentro de @section('heading'):
     <x-admin.page-header title="…" :count="12"><x-slot:actions>…</x-slot:actions></x-admin.page-header> --}}
@props(['title', 'count' => null])
<h1 {{ $attributes->class('adm-toolbar-heading') }}>{{ $title }}@if (! is_null($count))<span class="adm-count">{{ $count }}</span>@endif</h1>
@isset($actions)<div class="adm-toolbar-actions">{{ $actions }}</div>@endisset
