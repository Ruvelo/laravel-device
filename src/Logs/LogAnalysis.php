<?php

declare(strict_types=1);

namespace Ruvelo\Device\Logs;

use JsonSerializable;
use Ruvelo\Device\BotCategory;
use Ruvelo\Device\Bots\BotVerifier;
use Ruvelo\Device\Bots\VerificationStatus;
use Ruvelo\Device\Detector;
use Ruvelo\Device\Device;

/**
 * Who an access log's requests came from: people, search engines, AI
 * crawlers, other bots. Counts only, so memory stays flat however long the
 * log; the Detector remembers the last 500 User-Agents, which logs repeat a lot.
 */
final class LogAnalysis implements JsonSerializable
{
    public const GROUPS = ['humans', 'search', 'ai', 'other-bots', 'unknown'];

    public int $requests = 0;

    public int $unreadable = 0;

    /** @var array<string, int> */
    public array $groups = ['humans' => 0, 'search' => 0, 'ai' => 0, 'other-bots' => 0, 'unknown' => 0];

    /** @var array<string, int> Bots by category */
    public array $categories = [];

    /** @var array<string, int> */
    public array $aiBots = [];

    /** @var array<string, int> */
    public array $bots = [];

    /** @var array<string, int> People's browsers */
    public array $browsers = [];

    /** @var array<string, int> People's systems */
    public array $systems = [];

    /** @var array<string, int> People's device types */
    public array $types = [];

    /** @var array<string, int> Requests from bots that say they're a bot whose operator publishes IP ranges, by outcome */
    public array $verification = [];

    /** @var array<string, int> Bots whose IP isn't in their operator's ranges */
    public array $spoofed = [];

    /**
     * @param  BotVerifier|null  $verifier  One that uses synced IP ranges only: no DNS, no network
     */
    public function __construct(
        private readonly Detector $detector,
        private readonly ?BotVerifier $verifier = null,
    ) {}

    public function add(?string $userAgent, ?string $ip = null): void
    {
        if ($userAgent === null) {
            $this->unreadable++;

            return;
        }

        $this->requests++;
        $device = $this->detector->fromUserAgent($userAgent);
        $group = $this->group($device);
        $this->groups[$group]++;

        if ($device->isBot) {
            $name = (string) $device->botName;
            $category = ($device->botCategory ?? BotCategory::Other)->value;
            $this->categories[$category] = ($this->categories[$category] ?? 0) + 1;
            $this->bots[$name] = ($this->bots[$name] ?? 0) + 1;

            if ($group === 'ai') {
                $this->aiBots[$name] = ($this->aiBots[$name] ?? 0) + 1;
            }

            if ($this->verifier !== null && $ip !== null) {
                $status = $this->verifier->verify($name, $ip)->status;

                if ($status === VerificationStatus::Verified || $status === VerificationStatus::Spoofed) {
                    $this->verification[$status->value] = ($this->verification[$status->value] ?? 0) + 1;
                }

                if ($status === VerificationStatus::Spoofed) {
                    $this->spoofed[$name] = ($this->spoofed[$name] ?? 0) + 1;
                }
            }
        } elseif ($group === 'humans') {
            $browser = $device->browser->name ?? 'Unknown';
            $system = $device->os->name ?? 'Unknown';
            $this->browsers[$browser] = ($this->browsers[$browser] ?? 0) + 1;
            $this->systems[$system] = ($this->systems[$system] ?? 0) + 1;
            $this->types[$device->type->value] = ($this->types[$device->type->value] ?? 0) + 1;
        }
    }

    /** As a percentage of $of, or of all readable requests. */
    public function share(int $count, ?int $of = null): float
    {
        $of ??= $this->requests;

        return $of === 0 ? 0.0 : round($count / $of * 100, 1);
    }

    /**
     * The $limit largest counts, largest first, ties by name.
     *
     * @param  array<string, int>  $counts
     * @return array<string, int>
     */
    public static function top(array $counts, int $limit): array
    {
        uksort($counts, fn (string $a, string $b): int => [$counts[$b], $a] <=> [$counts[$a], $b]);

        return array_slice($counts, 0, max(0, $limit), true);
    }

    /** @return array<string, mixed> */
    public function toArray(int $top = 10): array
    {
        return [
            'requests' => $this->requests,
            'unreadable_lines' => $this->unreadable,
            'groups' => $this->groups,
            'bot_categories' => self::top($this->categories, PHP_INT_MAX),
            'ai_bots' => self::top($this->aiBots, $top),
            'bots' => self::top($this->bots, $top),
            'browsers' => self::top($this->browsers, $top),
            'systems' => self::top($this->systems, $top),
            'device_types' => self::top($this->types, PHP_INT_MAX),
            'verification' => $this->verifier === null ? null : [
                'verified' => $this->verification['verified'] ?? 0,
                'spoofed' => $this->verification['spoofed'] ?? 0,
                'spoofed_bots' => self::top($this->spoofed, $top),
            ],
        ];
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    private function group(Device $device): string
    {
        if ($device->isBot) {
            return match (true) {
                $device->botCategory === BotCategory::Search => 'search',
                $device->botCategory?->isAi() === true => 'ai',
                default => 'other-bots',
            };
        }

        // As Insights counts them.
        if ($device->userAgent === '' || (! $device->browser->known() && ! $device->os->known() && $device->type->value === 'unknown')) {
            return 'unknown';
        }

        return 'humans';
    }
}
