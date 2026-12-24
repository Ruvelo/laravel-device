<?php

declare(strict_types=1);

namespace Ruvelo\Device;

use Ruvelo\Device\Detection\Bots;

/**
 * What Agent::getCrawlerDetect() returns: a stand-in for the two methods
 * code written for jenssegers/agent used on Jaybizzle\CrawlerDetect,
 * answered by this package's bot list. For anything else, require
 * jaybizzle/crawler-detect yourself, or use $device->isBot and botName.
 */
final class CrawlerDetect
{
    private ?string $matches = null;

    public function __construct(private readonly string $userAgent = '') {}

    /** Whether the User-Agent (the agent's own when null) is a bot. */
    public function isCrawler(?string $userAgent = null): bool
    {
        $bot = Bots::match($userAgent ?? $this->userAgent);
        $this->matches = $bot['token'] ?? null;

        return $bot !== null;
    }

    /** The text the last isCrawler() call matched ("Googlebot", "curl"), or null. */
    public function getMatches(): ?string
    {
        return $this->matches;
    }
}
