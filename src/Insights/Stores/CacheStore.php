<?php

declare(strict_types=1);

namespace Ruvelo\Device\Insights\Stores;

use Illuminate\Contracts\Cache\Repository as Cache;
use Ruvelo\Device\Insights\Store;

/**
 * One cache counter per day and bucket, expiring on its own after keep_days.
 * Atomic on Redis, Memcached and the database cache; good enough elsewhere.
 */
final class CacheStore implements Store
{
    public function __construct(
        private readonly Cache $cache,
        private readonly int $keepDays = 90,
    ) {}

    public function increment(string $day, string $bucket, int $hits): void
    {
        $key = self::key($day, $bucket);

        // add() only writes when the key is missing, and sets the expiry once.
        $this->cache->add($key, 0, now()->addDays(max(1, $this->keepDays) + 1));
        $this->cache->increment($key, $hits);
    }

    public function read(array $days, array $buckets): array
    {
        $keys = [];
        foreach ($days as $day) {
            foreach ($buckets as $bucket) {
                $keys[self::key($day, $bucket)] = [$day, $bucket];
            }
        }

        if ($keys === []) {
            return [];
        }

        $counts = [];
        foreach ($this->cache->many(array_keys($keys)) as $key => $value) {
            if (is_numeric($value) && (int) $value > 0 && isset($keys[$key])) {
                [$day, $bucket] = $keys[$key];
                $counts[$day][$bucket] = (int) $value;
            }
        }

        return $counts;
    }

    private static function key(string $day, string $bucket): string
    {
        return 'device:insights:'.$day.':'.$bucket;
    }
}
