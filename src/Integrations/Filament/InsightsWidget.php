<?php

declare(strict_types=1);

namespace Ruvelo\Device\Integrations\Filament;

use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Ruvelo\Device\BotCategory;
use Ruvelo\Device\Insights\Insights;

/**
 * A Filament stats widget with the Insights counters: humans, all bots, AI
 * bots and search engines over the last days, each with a daily sparkline.
 * Only usable with filament/widgets (Filament 4.14+ or 5) installed. Add it to a
 * panel's ->widgets([...]) or a page's getHeaderWidgets(); extend it and
 * change $days for another range.
 */
class InsightsWidget extends StatsOverviewWidget
{
    /** How many days, ending today. */
    protected int $days = 7;

    protected function getHeading(): ?string
    {
        return 'Visitors';
    }

    protected function getDescription(): ?string
    {
        return "Requests in the last {$this->days} days, by Laravel Device.";
    }

    /** @return array<Stat> */
    protected function getStats(): array
    {
        $report = app(Insights::class)->report($this->days);
        $search = fn (string $bucket): bool => Insights::category($bucket) === BotCategory::Search;

        return [
            Stat::make('Humans', number_format($report->humans()))
                ->chart(self::floats($report->series('humans')))
                ->color('success'),
            Stat::make('Bots', number_format($report->bots()))
                ->description($report->total() > 0 ? round($report->bots() / $report->total() * 100).'% of requests' : null)
                ->chart(self::floats($report->series('bots'))),
            Stat::make('AI bots', number_format($report->aiBots()))
                ->description('Crawlers, AI search and assistants')
                ->chart(self::floats($report->series('ai')))
                ->color('warning'),
            Stat::make('Search engines', number_format(array_sum($report->series($search))))
                ->chart(self::floats($report->series($search))),
        ];
    }

    /**
     * @param  list<int>  $series
     * @return array<float>
     */
    private static function floats(array $series): array
    {
        return array_map(floatval(...), $series);
    }
}
