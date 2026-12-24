<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContentType;
use App\Http\Controllers\Controller;
use App\Models\ContentItem;
use App\Models\Redirect;
use App\Models\SupportMessage;
use App\Models\SiteSetting;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\Activitylog\Models\Activity;

class DashboardController extends Controller
{
    /** Períodos del gráfico: días, agrupación y formato de etiqueta. */
    public const PERIODS = [
        '30' => ['label' => 'Últimos 30 días', 'days' => 30, 'unit' => 'day'],
        '90' => ['label' => 'Últimos 90 días', 'days' => 90, 'unit' => 'week'],
        '365' => ['label' => 'Último año', 'days' => 365, 'unit' => 'month'],
    ];

    private const TZ = 'America/Guayaquil';

    public function index(Request $request): View
    {
        $period = array_key_exists((string) $request->query('periodo'), self::PERIODS) ? (string) $request->query('periodo') : '90';
        $now = CarbonImmutable::now(self::TZ);

        $published = ContentItem::query()->published();

        return view('admin.dashboard', [
            'settings' => SiteSetting::current(),
            'period' => $period,
            'publishedCount' => (clone $published)->count(),
            'publishedDemoCount' => (clone $published)->where('is_demo', true)->count(),
            'draftCount' => ContentItem::query()->where('status', 'draft')->count(),
            'upcomingCount' => ContentItem::query()->ofType(ContentType::Trainings)->published()
                ->whereNotNull('starts_at')->where('starts_at', '>=', now())->count(),
            'campaignCount' => ContentItem::query()->ofType(ContentType::Campaigns)->published()->count(),
            'activeLinks' => Redirect::query()->where('is_active', true)->count(),
            'supportNew' => SupportMessage::query()->unread()->count(),
            'supportPending' => SupportMessage::query()->where('status', '!=', SupportMessage::STATUS_DONE)->count(),
            'upcomingTrainings' => ContentItem::query()->ofType(ContentType::Trainings)->published()
                ->whereNotNull('starts_at')->where('starts_at', '>=', now())->orderBy('starts_at')->take(5)->get(),
            'recentItems' => ContentItem::query()->latest('updated_at')->take(8)->get(),
            'activities' => Activity::query()->with('causer')->latest('id')->take(8)->get(),
            'chart' => [
                'timeline' => $this->timeline(self::PERIODS[$period], $now),
                'byType' => $this->byType(),
            ],
        ]);
    }

    /**
     * Publicaciones por intervalo, separando contenido real y de demostración.
     * Los intervalos sin publicaciones se incluyen con valor cero.
     */
    private function timeline(array $period, CarbonImmutable $now): array
    {
        $unit = $period['unit'];
        $start = match ($unit) {
            'day' => $now->subDays($period['days'] - 1)->startOfDay(),
            'week' => $now->subDays($period['days'] - 1)->startOfWeek(),
            default => $now->subMonths(11)->startOfMonth(),
        };

        $buckets = [];
        for ($cursor = $start; $cursor <= $now; $cursor = $cursor->add(1, $unit)) {
            $buckets[$this->bucketKey($cursor, $unit)] = [
                'label' => match ($unit) {
                    'day' => $cursor->format('d/m'),
                    'week' => 'Sem. '.$cursor->format('d/m'),
                    default => ucfirst($cursor->locale('es')->translatedFormat('M Y')),
                },
                'real' => 0,
                'demo' => 0,
            ];
        }

        ContentItem::query()->where('status', 'published')->whereNotNull('published_at')
            ->where('published_at', '>=', $start->utc())->where('published_at', '<=', now())
            ->get(['published_at', 'is_demo'])
            ->each(function (ContentItem $item) use (&$buckets, $unit): void {
                $key = $this->bucketKey(CarbonImmutable::parse($item->published_at)->timezone(self::TZ), $unit);
                if (isset($buckets[$key])) {
                    $buckets[$key][$item->is_demo ? 'demo' : 'real']++;
                }
            });

        return [
            'labels' => array_column($buckets, 'label'),
            'real' => array_column($buckets, 'real'),
            'demo' => array_column($buckets, 'demo'),
        ];
    }

    private function bucketKey(CarbonImmutable $date, string $unit): string
    {
        return match ($unit) {
            'day' => $date->format('Y-m-d'),
            'week' => $date->startOfWeek()->format('Y-m-d'),
            default => $date->format('Y-m'),
        };
    }

    /** Contenido activo (sin papelera) agrupado por tipo. */
    private function byType(): array
    {
        $counts = ContentItem::query()->selectRaw('type, count(*) as total')->groupBy('type')->pluck('total', 'type');

        $rows = collect(ContentType::cases())
            ->map(fn (ContentType $type) => ['label' => $type->label(), 'total' => (int) ($counts[$type->value] ?? 0)])
            ->filter(fn (array $row) => $row['total'] > 0)
            ->values();

        return [
            'labels' => $rows->pluck('label')->all(),
            'totals' => $rows->pluck('total')->all(),
        ];
    }
}
