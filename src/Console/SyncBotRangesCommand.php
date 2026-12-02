<?php

declare(strict_types=1);

namespace Ruvelo\Device\Console;

use Illuminate\Console\Command;
use Ruvelo\Device\Bots\RangeStore;
use Ruvelo\Device\Bots\RangeSyncer;

/**
 * Downloads the IP ranges bot operators publish, for Device::bot()->isVerified().
 * Schedule it weekly.
 */
final class SyncBotRangesCommand extends Command
{
    protected $signature = 'device:sync-bot-ranges
        {--only=* : Only these sources, operators or bots (e.g. --only=Google --only=GPTBot)}';

    protected $description = 'Download the IP ranges bot operators publish, to verify bots';

    public function handle(RangeSyncer $syncer, RangeStore $store): int
    {
        /** @var list<string> $only */
        $only = array_values(array_filter((array) $this->option('only'), 'is_string'));

        if ($only !== [] && RangeSyncer::select($only) === []) {
            $this->components->error('No source matches '.implode(', ', $only).'.');

            return self::FAILURE;
        }

        $report = $syncer->sync($only === [] ? null : $only);

        $this->table(
            ['Operator', 'Source', 'Ranges', 'Status'],
            array_map(fn (array $row): array => [
                $row['operator'],
                $row['url'],
                $row['ok'] ? (string) $row['count'] : '-',
                $row['ok'] ? 'ok' : 'failed: '.$row['error'].' (kept the previous ranges)',
            ], $report),
        );

        $failed = count(array_filter($report, fn (array $row): bool => ! $row['ok']));

        if ($failed > 0) {
            $this->components->warn("{$failed} of ".count($report)." sources failed. Stored in {$store->path}.");

            return self::FAILURE;
        }

        $this->components->info(count($report)." sources synced to {$store->path}.");

        return self::SUCCESS;
    }
}
