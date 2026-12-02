<?php

declare(strict_types=1);

namespace Ruvelo\Device\Insights;

use Carbon\CarbonInterface;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Ruvelo\Device\BotCategory;
use Ruvelo\Device\Device;
use Throwable;

/**
 * Counts what visits the site, per day: people, each kind of bot, and
 * requests that can't be told apart. Off unless device.insights.enabled is
 * true. Nothing personal is kept: a day, a bucket name and a number.
 *
 *     app(Insights::class)->report(7)->humans();
 *
 * Buckets are "human", "unknown" (no usable User-Agent), and "bot:<category>"
 * with a BotCategory value ("bot:search", "bot:ai-crawler", "bot:other" for
 * unlisted bots). Bots get ":verified" or ":unverified" appended when they
 * can be checked: see verifyBotsUsing().
 */
final class Insights
{
    public const HUMAN = 'human';

    public const UNKNOWN = 'unknown';

    private ?Store $resolvedStore = null;

    /** @var (Closure(Device, Request|null): ?bool)|null */
    private ?Closure $verifier = null;

    private bool $reportedFailure = false;

    /**
     * @param  Store|(Closure(): Store)  $store  A closure delays connecting until the first count
     * @param  float  $sampleRate  Share of requests counted, 0 to 1; each counted one weighs 1/rate
     * @param  (Closure(Device, Request|null): ?bool)|null  $verifier  See verifyBotsUsing()
     */
    public function __construct(
        private readonly Store|Closure $store,
        private readonly bool $enabled = true,
        private readonly float $sampleRate = 1.0,
        ?Closure $verifier = null,
    ) {
        $this->verifier = $verifier;
    }

    public function enabled(): bool
    {
        return $this->enabled;
    }

    /**
     * Count one visit, subject to sampling. Never throws: a counter that
     * can't be written is reported once and otherwise ignored.
     */
    public function record(Device $device, ?Request $request = null): void
    {
        if (! $this->enabled || ! $this->sampled()) {
            return;
        }

        $this->count($this->bucketFor($device, $request), $this->weight());
    }

    /** Add hits to a bucket directly, e.g. when importing counts. Ignores sampling. */
    public function count(string $bucket, int $hits = 1, ?CarbonInterface $at = null): void
    {
        if ($hits <= 0) {
            return;
        }

        try {
            $this->store()->increment(($at ?? Carbon::now())->toDateString(), $bucket, $hits);
        } catch (Throwable $e) {
            if (! $this->reportedFailure) {
                $this->reportedFailure = true;
                report($e);
            }
        }
    }

    public function bucketFor(Device $device, ?Request $request = null): string
    {
        if ($device->isBot) {
            $bucket = 'bot:'.($device->botCategory ?? BotCategory::Other)->value;

            if ($this->verifier !== null) {
                $verified = ($this->verifier)($device, $request);

                if ($verified !== null) {
                    $bucket .= $verified ? ':verified' : ':unverified';
                }
            }

            return $bucket;
        }

        if ($device->userAgent === '' || (! $device->browser->known() && ! $device->os->known() && $device->type->value === 'unknown')) {
            return self::UNKNOWN;
        }

        return self::HUMAN;
    }

    /**
     * Split bots into verified and unverified. By default (insights.verify_bots)
     * this is the package's own bot verification, which answers only once
     * `device:sync-bot-ranges` has run or DNS checks are on. Pass your own
     * check, or null to turn it off. Return null when a bot can't be checked;
     * it's then counted without either.
     *
     * @param  (Closure(Device, Request|null): ?bool)|null  $verifier
     */
    public function verifyBotsUsing(?Closure $verifier): void
    {
        $this->verifier = $verifier;
    }

    /** The counts of the last $days days, ending today (or $until). */
    public function report(int $days = 7, ?CarbonInterface $until = null): Report
    {
        $until = Carbon::instance($until ?? Carbon::now())->startOfDay();
        $days = max(1, min($days, 366));

        $dates = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $dates[] = $until->copy()->subDays($i)->toDateString();
        }

        $counts = $this->store()->read($dates, self::buckets());

        $rows = [];
        foreach ($dates as $date) {
            $rows[$date] = $counts[$date] ?? [];
        }

        return new Report($rows);
    }

    /**
     * Every bucket, in display order.
     *
     * @return list<string>
     */
    public static function buckets(): array
    {
        $buckets = [self::HUMAN];

        foreach (BotCategory::cases() as $category) {
            $buckets[] = 'bot:'.$category->value;
            $buckets[] = 'bot:'.$category->value.':verified';
            $buckets[] = 'bot:'.$category->value.':unverified';
        }

        $buckets[] = self::UNKNOWN;

        return $buckets;
    }

    /** "AI crawler (verified)", "Humans"... */
    public static function label(string $bucket): string
    {
        if ($bucket === self::HUMAN) {
            return 'Humans';
        }

        if ($bucket === self::UNKNOWN) {
            return 'Unknown';
        }

        $parts = explode(':', $bucket);
        $label = BotCategory::tryFrom($parts[1] ?? '')?->label() ?? $bucket;

        return isset($parts[2]) ? "{$label} ({$parts[2]})" : $label;
    }

    /** The BotCategory a bucket counts, or null for humans and unknown. */
    public static function category(string $bucket): ?BotCategory
    {
        return str_starts_with($bucket, 'bot:') ? BotCategory::tryFrom(explode(':', $bucket)[1] ?? '') : null;
    }

    private function sampled(): bool
    {
        if ($this->sampleRate >= 1.0) {
            return true;
        }

        return $this->sampleRate > 0.0 && mt_rand() / mt_getrandmax() < $this->sampleRate;
    }

    private function weight(): int
    {
        return $this->sampleRate >= 1.0 || $this->sampleRate <= 0.0 ? 1 : max(1, (int) round(1 / $this->sampleRate));
    }

    private function store(): Store
    {
        if ($this->resolvedStore !== null) {
            return $this->resolvedStore;
        }

        return $this->resolvedStore = $this->store instanceof Store ? $this->store : ($this->store)();
    }
}
