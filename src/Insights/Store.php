<?php

declare(strict_types=1);

namespace Ruvelo\Device\Insights;

/**
 * Where the daily counters live. Only a date, a bucket name and a number are
 * ever stored: no IP addresses, User-Agents, URLs or anything else personal.
 */
interface Store
{
    /** Add $hits to one bucket's counter for one day ("2026-12-03"). */
    public function increment(string $day, string $bucket, int $hits): void;

    /**
     * The counters for these days, with buckets that were never counted left out.
     *
     * @param  list<string>  $days  "Y-m-d"
     * @param  list<string>  $buckets  The buckets to look for (a cache can't list its keys)
     * @return array<string, array<string, int>> day => bucket => hits
     */
    public function read(array $days, array $buckets): array;
}
