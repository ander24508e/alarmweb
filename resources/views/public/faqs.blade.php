@extends('layouts.public')

@section('title', 'Preguntas frecuentes · '.$settings->short_name)
@if ($faqSchema) @section('schema_json')<script type="application/ld+json">{!! $faqSchema !!}</script>@endsection @endif

@section('content')
    <header class="public-page-heading"><div class="container py-5"><p class="eyebrow">Ayuda ciudadana</p><h1 class="display-5 fw-bold">Preguntas frecuentes</h1><p class="lead mb-0">Respuestas sobre las alarmas comunitarias, las capacitaciones y los programas del Consejo.</p></div></header>
    <section class="container py-5 py-lg-6">
        @if ($items->isNotEmpty())
            <div class="faq-tools"><label class="visually-hidden" for="faqSearch">Buscar en preguntas frecuentes</label><div class="faq-search-wrap"><i class="bi bi-search" aria-hidden="true"></i><input class="form-control" id="faqSearch" type="search" data-faq-search placeholder="Buscar una pregunta" autocomplete="off"></div><p class="small text-secondary mb-0" data-faq-count role="status" aria-live="polite">{{ $items->count() }} preguntas</p></div>
            <div class="faq-list" id="faqList">
                @foreach ($items as $item)
                    <details class="faq-item" data-faq-item>
                        <summary class="faq-question"><span>{{ $item->title }} @if ($item->is_demo)<span class="demo-label ms-2">Demostración</span>@endif</span><i class="bi bi-chevron-down faq-chevron" aria-hidden="true"></i></summary>
                        <div class="faq-answer"><div class="faq-answer-inner"><p class="mb-0">{{ $item->body ?: $item->excerpt }}</p></div></div>
                    </details>
                @endforeach
            </div>
            <div class="empty-content mt-3" data-faq-empty hidden><i class="bi bi-search" aria-hidden="true"></i><p>No encontramos preguntas con esos términos. Prueba otra búsqueda.</p></div>
            @if ($items->hasPages())<div class="mt-4">{{ $items->links() }}</div>@endif
        @else
            <div class="empty-content"><i class="bi bi-question-circle" aria-hidden="true"></i><p>Las preguntas y respuestas oficiales se agregarán aquí.</p></div>
        @endif
    </section>
@endsection
