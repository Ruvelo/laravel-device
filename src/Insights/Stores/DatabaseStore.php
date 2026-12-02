<?php

declare(strict_types=1);

namespace Ruvelo\Device\Insights\Stores;

use Illuminate\Database\ConnectionInterface;
use Ruvelo\Device\Insights\Store;

/**
 * One small table, one row per day and bucket, upserted (see increment()). Publish its migration
 * with `php artisan vendor:publish --tag=device-migrations`.
 *
 * Rows older than keep_days are deleted now and then (on about one write in
 * 500), so the table stays at a few thousand rows without a scheduled job.
 */
final class DatabaseStore implements Store
{
    private const PRUNE_ODDS = 500;

    public function __construct(
        private readonly ConnectionInterface $connection,
        private readonly string $table = 'device_insights',
        private readonly int $keepDays = 90,
    ) {}

    public function increment(string $day, string $bucket, int $hits): void
    {
        // An upsert in two portable steps, without raw SQL: after the first
        // hit of the day a bucket's row exists, so it's a single UPDATE.
        // insertOrIgnore covers two requests racing to create the row.
        $row = fn () => $this->connection->table($this->table)->where('day', $day)->where('bucket', $bucket);

        if ($row()->increment('hits', $hits) === 0
            && $this->connection->table($this->table)->insertOrIgnore(['day' => $day, 'bucket' => $bucket, 'hits' => $hits]) === 0) {
            $row()->increment('hits', $hits);
        }

        if (random_int(1, self::PRUNE_ODDS) === 1) {
            $this->prune();
        }
    }

    public function read(array $days, array $buckets): array
    {
        if ($days === [] || $buckets === []) {
            return [];
        }

        $rows = $this->connection->table($this->table)
            ->whereIn('day', $days)
            ->whereIn('bucket', $buckets)
            ->get(['day', 'bucket', 'hits']);

        $counts = [];
        foreach ($rows as $row) {
            $row = (array) $row;
            if ((int) $row['hits'] > 0) {
                $counts[(string) $row['day']][(string) $row['bucket']] = (int) $row['hits'];
            }
        }

        return $counts;
    }

    /** Delete the days older than keep_days. */
    public function prune(): int
    {
        return $this->connection->table($this->table)
            ->where('day', '<', now()->subDays(max(1, $this->keepDays))->toDateString())
            ->delete();
    }
}
