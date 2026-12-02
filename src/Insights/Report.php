<?php

declare(strict_types=1);

namespace Ruvelo\Device\Insights;

use Illuminate\Contracts\Support\Arrayable;
use JsonSerializable;

/**
 * Daily counts for a range of days, oldest first. With sampling the numbers
 * are estimates.
 *
 * @implements Arrayable<string, mixed>
 */
final readonly class Report implements Arrayable, JsonSerializable
{
    /**
     * @param  array<string, array<string, int>>  $days  "Y-m-d" => bucket => hits, every day present
     */
    public function __construct(public array $days) {}

    /** All visits, or one bucket's. */
    public function total(?string $bucket = null): int
    {
        $total = 0;
        foreach ($this->days as $counts) {
            $total += $bucket === null ? array_sum($counts) : ($counts[$bucket] ?? 0);
        }

        return $total;
    }

    public function humans(): int
    {
        return $this->total(Insights::HUMAN);
    }

    public function bots(): int
    {
        return $this->sum(fn (string $bucket): bool => Insights::category($bucket) !== null);
    }

    /** AI crawlers, AI search and AI assistants together. */
    public function aiBots(): int
    {
        return $this->sum(fn (string $bucket): bool => Insights::category($bucket)?->isAi() ?? false);
    }

    /**
     * Each bucket's total, in display order, without empty buckets.
     *
     * @return array<string, int>
     */
    public function totals(): array
    {
        $totals = [];
        foreach (Insights::buckets() as $bucket) {
            if (($total = $this->total($bucket)) > 0) {
                $totals[$bucket] = $total;
            }
        }

        return $totals;
    }

    /**
     * Counts per day, oldest first, for sparklines: one bucket's, or the sum
     * of the buckets a filter accepts ("humans", "bots" and "ai" work too).
     *
     * @param  string|(callable(string): bool)  $bucket
     * @return list<int>
     */
    public function series(string|callable $bucket): array
    {
        $filter = match (true) {
            ! is_string($bucket) => $bucket,
            $bucket === 'humans' => fn (string $b): bool => $b === Insights::HUMAN,
            $bucket === 'bots' => fn (string $b): bool => Insights::category($b) !== null,
            $bucket === 'ai' => fn (string $b): bool => Insights::category($b)?->isAi() ?? false,
            default => fn (string $b): bool => $b === $bucket,
        };

        $series = [];
        foreach ($this->days as $counts) {
            $total = 0;
            foreach ($counts as $name => $hits) {
                if ($filter((string) $name)) {
                    $total += $hits;
                }
            }
            $series[] = $total;
        }

        return $series;
    }

    /** @return array{days: array<string, array<string, int>>, totals: array<string, int>, humans: int, bots: int, ai_bots: int, total: int} */
    public function toArray(): array
    {
        return [
            'days' => $this->days,
            'totals' => $this->totals(),
            'humans' => $this->humans(),
            'bots' => $this->bots(),
            'ai_bots' => $this->aiBots(),
            'total' => $this->total(),
        ];
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    /** @param  callable(string): bool  $filter */
    private function sum(callable $filter): int
    {
        $total = 0;
        foreach ($this->days as $counts) {
            foreach ($counts as $bucket => $hits) {
                if ($filter((string) $bucket)) {
                    $total += $hits;
                }
            }
        }

        return $total;
    }
}
