{{-- Simulación de contenido mientras carga una consulta real. Uso: <x-admin.skeleton :rows="5" /> o variant="detail" --}}
@props(['rows' => 5, 'variant' => 'list'])
<div {{ $attributes->class(['adm-skeleton', 'adm-skeleton-'.$variant]) }} aria-hidden="true">
    @if ($variant === 'detail')
        <span class="adm-skel adm-skel-media"></span>
        <span class="adm-skel adm-skel-title"></span>
        <span class="adm-skel adm-skel-line"></span>
        <span class="adm-skel adm-skel-line short"></span>
    @else
        @for ($i = 0; $i < $rows; $i++)
            <span class="adm-skel adm-skel-row"></span>
        @endfor
    @endif
</div>
