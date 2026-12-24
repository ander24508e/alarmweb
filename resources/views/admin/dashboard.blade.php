@extends('layouts.admin')

@section('title', 'Panel administrativo')

@php
    $tz = 'America/Guayaquil';
    $contentIndex = fn ($item) => route('admin.content.index', ['type' => $item->type, 'sel' => $item->id]);
    $realPublished = $publishedCount - $publishedDemoCount;
    $hasTimeline = array_sum($chart['timeline']['real']) + array_sum($chart['timeline']['demo']) > 0;
@endphp

@section('heading')
    <x-admin.page-header :title="'Hola, '.auth()->user()->name">
        <x-slot:actions>
            @can('content.create')
            <a class="btn btn-light" href="{{ route('admin.content.create', ['type' => 'news']) }}"><i class="bi bi-plus-lg" aria-hidden="true"></i> Nueva noticia</a>
            @endcan
            <a class="btn btn-outline-light" href="{{ route('home') }}" target="_blank" rel="noopener noreferrer"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> Ver portal público</a>
        </x-slot:actions>
    </x-admin.page-header>
@endsection

@section('content')
    <div class="adm-stats" role="list" aria-label="Indicadores">
        <x-admin.stat-card role="listitem" label="Contenido publicado" :value="$publishedCount" icon="bi-broadcast" tone="success"
            :hint="$publishedDemoCount > 0 ? $realPublished.' reales · '.$publishedDemoCount.' de demostración' : 'Visible en el portal'" />
        <x-admin.stat-card role="listitem" label="Borradores pendientes" :value="$draftCount" icon="bi-pencil-square" tone="warning" hint="Por revisar y publicar" />
        <x-admin.stat-card role="listitem" label="Próximas capacitaciones" :value="$upcomingCount" icon="bi-calendar-event" tone="primary" :href="route('admin.content.index', ['type' => 'trainings'])" hint="Programadas a futuro" />
        <x-admin.stat-card role="listitem" label="Campañas activas" :value="$campaignCount" icon="bi-megaphone" tone="accent" :href="route('admin.content.index', ['type' => 'campaigns', 'filter' => 'published'])" :hint="$activeLinks.' '.($activeLinks === 1 ? 'enlace corto activo' : 'enlaces cortos activos')" />
        @can('support.view')
        <x-admin.stat-card role="listitem" label="Mensajes de soporte" :value="$supportPending" icon="bi-chat-left-text" tone="warning" :href="route('admin.support.index', $supportNew > 0 ? ['estado' => 'new'] : [])"
            :hint="$supportNew > 0 ? $supportNew.' '.($supportNew === 1 ? 'nuevo sin leer' : 'nuevos sin leer') : 'Pendientes de atender'" />
        @endcan
    </div>

    <div class="adm-dash-grid">
        <section class="admin-card adm-dash-recent" aria-labelledby="dash-recent-title" id="actividad">
            <div class="adm-card-head">
                <h2 class="h5 mb-0" id="dash-recent-title">Últimas modificaciones</h2>
                <span class="adm-card-head-hint">Selecciona para abrir su detalle</span>
            </div>
            @if ($recentItems->isNotEmpty())
                <ul class="adm-feed">
                    @foreach ($recentItems as $item)
                        @php($type = \App\Enums\ContentType::from($item->type))
                        <li>
                            <a class="adm-feed-item" href="{{ $contentIndex($item) }}">
                                <span class="adm-feed-main">
                                    <strong>{{ $item->title }}</strong>
                                    <span>{{ $type->label() }} · <time datetime="{{ $item->updated_at->toIso8601String() }}" title="{{ $item->updated_at->timezone($tz)->format('d/m/Y H:i') }}">{{ $item->updated_at->locale('es')->diffForHumans() }}</time></span>
                                </span>
                                <x-admin.status-badge :status="$item->status" :label="$type->statuses()[$item->status] ?? $item->status" :demo="$item->is_demo" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            @else
                <x-admin.empty-state icon="bi-journal-text" title="Aún no hay contenido editorial.">Crea la primera noticia o campaña para verla aquí.</x-admin.empty-state>
            @endif
        </section>

        <section class="admin-card adm-dash-chart" aria-labelledby="dash-chart-title">
            <div class="adm-card-head">
                <h2 class="h5 mb-0" id="dash-chart-title">Publicaciones por período</h2>
                <nav class="adm-segmented" aria-label="Período del gráfico">
                    @foreach (\App\Http\Controllers\Admin\DashboardController::PERIODS as $key => $option)
                        <a class="{{ $period === $key ? 'active' : '' }}" href="{{ route('dashboard', ['periodo' => $key]) }}" @if ($period === $key) aria-current="true" @endif>{{ $option['label'] }}</a>
                    @endforeach
                </nav>
            </div>
            @if ($hasTimeline)
                <div class="adm-chart-box"><canvas data-adm-chart="timeline" role="img" aria-label="Gráfico de publicaciones reales y de demostración por intervalo"></canvas></div>
            @else
                <x-admin.empty-state icon="bi-bar-chart" title="Sin publicaciones en este período">El gráfico muestra solo datos reales; elige un período más amplio.</x-admin.empty-state>
            @endif
            <div class="adm-chart-split">
                <div class="adm-chart-box is-small">
                    @if (count($chart['byType']['totals']))
                        <canvas data-adm-chart="types" role="img" aria-label="Gráfico de contenido activo por tipo"></canvas>
                    @endif
                </div>
                <dl class="adm-legend-list">
                    @forelse ($chart['byType']['labels'] as $index => $label)
                        <div><dt><span class="adm-legend-dot" data-index="{{ $index }}"></span>{{ $label }}</dt><dd>{{ $chart['byType']['totals'][$index] }}</dd></div>
                    @empty
                        <div><dt>Sin contenido registrado</dt><dd>0</dd></div>
                    @endforelse
                </dl>
            </div>
            <script type="application/json" data-adm-chart-data>@json($chart)</script>
        </section>

        <section class="admin-card adm-dash-upcoming" aria-labelledby="dash-upcoming-title" id="proximos">
            <div class="adm-card-head">
                <h2 class="h5 mb-0" id="dash-upcoming-title">Próximas capacitaciones</h2>
                @can('content.create')
                <a class="adm-card-head-link" href="{{ route('admin.content.create', ['type' => 'trainings']) }}"><i class="bi bi-plus-lg" aria-hidden="true"></i> Programar</a>
                @endcan
            </div>
            @if ($upcomingTrainings->isNotEmpty())
                <ul class="adm-events">
                    @foreach ($upcomingTrainings as $training)
                        @php($starts = $training->starts_at->timezone($tz))
                        <li>
                            <a href="{{ $contentIndex($training) }}">
                                <span class="adm-event-date"><strong>{{ $starts->format('d') }}</strong><span>{{ $starts->locale('es')->translatedFormat('M') }}</span></span>
                                <span class="adm-event-info"><strong>{{ $training->title }}</strong><span>{{ $starts->format('H:i') }} · {{ $training->location ?: 'Lugar por confirmar' }}</span></span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @else
                <x-admin.empty-state icon="bi-calendar-x" title="No hay fechas próximas publicadas.">Programa una capacitación para mostrarla en el portal.</x-admin.empty-state>
            @endif
        </section>

        <section class="admin-card adm-dash-log" aria-labelledby="dash-log-title">
            <div class="adm-card-head">
                <h2 class="h5 mb-0" id="dash-log-title">Registro de actividad</h2>
            </div>
            @if ($activities->isNotEmpty())
                <ul class="adm-log">
                    @foreach ($activities as $activity)
                        <li>
                            <span class="adm-log-dot adm-log-{{ $activity->log_name }}" aria-hidden="true"></span>
                            <span><strong>{{ $activity->causer?->name ?? 'Sistema' }}</strong> {{ \Illuminate\Support\Str::lcfirst($activity->description) }}
                                @if ($title = $activity->properties['title'] ?? null)<em>«{{ $title }}»</em>@endif
                                <time datetime="{{ $activity->created_at->toIso8601String() }}">{{ $activity->created_at->locale('es')->diffForHumans() }}</time>
                            </span>
                        </li>
                    @endforeach
                </ul>
            @else
                <x-admin.empty-state icon="bi-clock-history" title="Sin actividad registrada">Los cambios de contenido, archivos y enlaces aparecerán aquí.</x-admin.empty-state>
            @endif
        </section>
    </div>
@endsection
