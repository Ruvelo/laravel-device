<?php

declare(strict_types=1);

namespace Ruvelo\Device\Bots;

use Ruvelo\Device\BotCategory;
use Ruvelo\Device\Detection\Bots;

/**
 * The robots.txt User-agent tokens operators document for their bots. They
 * usually equal the bot's name (matching is case-insensitive, RFC 9309), but
 * not always: Bing's is "bingbot", Yandex's "Yandex", the Internet Archive's
 * "archive.org_bot". Google-Extended and Applebot-Extended are tokens only:
 * they never appear in a User-Agent.
 *
 * An empty list means robots.txt doesn't apply: fetchers acting for a person
 * that their operators say ignore it, or browsers an AI agent drives.
 */
final class RobotsTokens
{
    /** @var array<string, list<string>> */
    public const OVERRIDES = [
        // https://developers.google.com/search/docs/crawling-indexing/google-special-case-crawlers
        // AdsBot ignores "User-agent: *" and must be named.
        'AdsBot-Google' => ['AdsBot-Google', 'AdsBot-Google-Mobile'],
        // https://developers.google.com/search/docs/crawling-indexing/google-user-triggered-fetchers
        // "user-triggered fetchers generally ignore robots.txt rules".
        'APIs-Google' => [],
        'FeedFetcher-Google' => [],
        'Google-Read-Aloud' => [],
        'Google-Site-Verification' => [],
        'Google-GeminiNotebook' => [],
        'Google-NotebookLM' => [],
        'Google-Agent' => [],
        'Google-PageRenderer' => [],
        // https://support.claude.com/en/articles/18234133: robots.txt preferences don't apply to it.
        'Claude-Agent' => [],
        'Bingbot' => ['bingbot'],
        'AdIdxBot' => ['adidxbot'],
        'YandexBot' => ['Yandex'],
        'Facebook' => ['facebookexternalhit'],
        'Internet Archive' => ['archive.org_bot'],
        'Alexa' => ['ia_archiver'],
        'Moz' => ['rogerbot'],
    ];

    /**
     * @return list<string>
     */
    public static function for(string $bot): array
    {
        if (array_key_exists($bot, self::OVERRIDES)) {
            return self::OVERRIDES[$bot];
        }

        // Names with spaces or other punctuation aren't tokens.
        return preg_match('/^[A-Za-z0-9._-]+$/', $bot) ? [$bot] : [];
    }

    /**
     * Every known bot of a category that robots.txt can address, by name.
     * HTTP clients (curl, python-requests...) never read robots.txt.
     *
     * @return array<string, list<string>> Bot name => tokens
     */
    public static function forCategory(BotCategory $category): array
    {
        if ($category === BotCategory::Tool) {
            return [];
        }

        $bots = [];
        foreach (Bots::rules() as [, $name, $ruleCategory]) {
            if ($ruleCategory === $category && ! isset($bots[$name]) && ($tokens = self::for($name)) !== []) {
                $bots[$name] = $tokens;
            }
        }

        return $bots;
    }
}
