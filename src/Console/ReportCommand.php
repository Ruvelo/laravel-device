<?php

declare(strict_types=1);

namespace Ruvelo\Device\Console;

use Illuminate\Console\Command;
use Ruvelo\Device\Insights\Insights;

/**
 * Prints the Insights counters: one row per day, one column per bucket seen.
 */
final class ReportCommand extends Command
{
    protected $signature = 'device:report
        {--days=7 : How many days, ending today}
        {--json : Print JSON instead of a table}';

    protected $description = 'Show who visited in the last days: humans, search engines, AI crawlers and other bots';

    public function handle(Insights $insights): int
    {
        $days = filter_var($this->option('days'), FILTER_VALIDATE_INT);

        if ($days === false || $days < 1 || $days > 366) {
            $this->components->error('--days must be a whole number from 1 to 366.');

            return self::FAILURE;
        }

        $report = $insights->report($days);

        if ($this->option('json')) {
            $this->line((string) json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

            return self::SUCCESS;
        }

        if (! $insights->enabled()) {
            $this->components->warn('Insights are off, so nothing new is being counted. Set DEVICE_INSIGHTS=true to start.');
        }

        $buckets = array_keys($report->totals());

        if ($buckets === []) {
            $this->components->info("Nothing counted in the last {$days} days.");

            return self::SUCCESS;
        }

        $rows = [];
        foreach ($report->days as $day => $counts) {
            $row = [$day];
            foreach ($buckets as $bucket) {
                $row[] = number_format($counts[$bucket] ?? 0);
            }
            $row[] = number_format(array_sum($counts));
            $rows[] = $row;
        }

        $rows[] = ['Total', ...array_map(fn (string $bucket): string => number_format($report->total($bucket)), $buckets), number_format($report->total())];

        $this->table(['Day', ...array_map(Insights::label(...), $buckets), 'All'], $rows);

        $total = max(1, $report->total());
        $this->line(sprintf(
            '  Humans %d%%, bots %d%% (AI %d%%).',
            round($report->humans() / $total * 100),
            round($report->bots() / $total * 100),
            round($report->aiBots() / $total * 100),
        ));

        return self::SUCCESS;
    }
}
