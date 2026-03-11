<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ContentActivityChart extends ChartWidget
{
    protected static ?string $heading = 'Publishing Activity (Last 14 Days)';

    protected static ?int $sort = 2;

    protected static ?string $pollingInterval = '120s';

    protected int|string|array $columnSpan = 'full';

    protected function getData(): array
    {
        return Cache::remember('admin.dashboard.content-activity', 300, function (): array {
            $end = Carbon::today();
            $start = $end->copy()->subDays(13);

            $days = collect(range(0, 13))
                ->map(fn (int $offset) => $start->copy()->addDays($offset))
                ->values();

            $postCounts = $this->publishedCountByDay('post', $start, $end);
            $portfolioCounts = $this->publishedCountByDay('portfolio', $start, $end);
            $commentCounts = $this->commentsCountByDay($start, $end);

            return [
                'datasets' => [
                    [
                        'label' => 'Published Posts',
                        'data' => $this->seriesForDays($days, $postCounts),
                        'borderColor' => '#2563eb',
                        'backgroundColor' => 'rgba(37, 99, 235, 0.15)',
                        'tension' => 0.25,
                    ],
                    [
                        'label' => 'Published Portfolio',
                        'data' => $this->seriesForDays($days, $portfolioCounts),
                        'borderColor' => '#059669',
                        'backgroundColor' => 'rgba(5, 150, 105, 0.15)',
                        'tension' => 0.25,
                    ],
                    [
                        'label' => 'New Comments',
                        'data' => $this->seriesForDays($days, $commentCounts),
                        'borderColor' => '#d97706',
                        'backgroundColor' => 'rgba(217, 119, 6, 0.15)',
                        'tension' => 0.25,
                    ],
                ],
                'labels' => $days->map(fn (Carbon $day) => $day->format('m-d'))->all(),
            ];
        });
    }

    protected function getType(): string
    {
        return 'line';
    }

    private function publishedCountByDay(string $type, Carbon $start, Carbon $end): Collection
    {
        return DB::table('content_i18n')
            ->join('contents', 'contents.id', '=', 'content_i18n.content_id')
            ->selectRaw('DATE(COALESCE(content_i18n.published_at, content_i18n.created_at)) as day')
            ->selectRaw('COUNT(DISTINCT content_i18n.content_id) as total')
            ->where('contents.type', $type)
            ->where('content_i18n.status', 'published')
            ->whereBetween(DB::raw('DATE(COALESCE(content_i18n.published_at, content_i18n.created_at))'), [
                $start->toDateString(),
                $end->toDateString(),
            ])
            ->groupBy('day')
            ->pluck('total', 'day');
    }

    private function commentsCountByDay(Carbon $start, Carbon $end): Collection
    {
        return DB::table('comments')
            ->selectRaw('DATE(created_at) as day, COUNT(*) as total')
            ->whereBetween(DB::raw('DATE(created_at)'), [$start->toDateString(), $end->toDateString()])
            ->groupBy('day')
            ->pluck('total', 'day');
    }

    private function seriesForDays(Collection $days, Collection $countMap): array
    {
        return $days
            ->map(fn (Carbon $day) => (int) ($countMap[$day->toDateString()] ?? 0))
            ->all();
    }
}
