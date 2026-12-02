<?php

declare(strict_types=1);

namespace Ruvelo\Device\Bots;

/**
 * How each bot operator says to check that a request really comes from them.
 *
 * Only what the operators publish themselves, from the documentation page
 * given with each entry (checked December 2026). A bot without an entry has no
 * published method, so its verification is null rather than false: Meta, for
 * example, documents its User-Agents but no IP list or hostname.
 *
 * Bot names are Device::$botName values (see Detection\Bots).
 */
final class Operators
{
    /**
     * IP range files. "json" is the {"prefixes": [{"ipv4Prefix": ...}]} shape
     * Google introduced and most operators copied; "html" is the same JSON
     * printed inside a documentation page (Amazon); "sail" is the TOML file of
     * draft-kelley-webbotauth-sail, read for one service.
     *
     * @var array<string, array{operator: string, url: string, format: 'json'|'html'|'sail', docs: string, service?: string}>
     */
    public const SOURCES = [
        'google-common-crawlers' => [
            'operator' => 'Google',
            'url' => 'https://developers.google.com/static/crawling/ipranges/common-crawlers.json',
            'format' => 'json',
            'docs' => 'https://developers.google.com/search/docs/crawling-indexing/verifying-googlebot',
        ],
        'google-special-crawlers' => [
            'operator' => 'Google',
            'url' => 'https://developers.google.com/static/crawling/ipranges/special-crawlers.json',
            'format' => 'json',
            'docs' => 'https://developers.google.com/search/docs/crawling-indexing/verifying-googlebot',
        ],
        'google-user-triggered-fetchers' => [
            'operator' => 'Google',
            'url' => 'https://developers.google.com/static/crawling/ipranges/user-triggered-fetchers.json',
            'format' => 'json',
            'docs' => 'https://developers.google.com/search/docs/crawling-indexing/verifying-googlebot',
        ],
        'google-user-triggered-fetchers-google' => [
            'operator' => 'Google',
            'url' => 'https://developers.google.com/static/crawling/ipranges/user-triggered-fetchers-google.json',
            'format' => 'json',
            'docs' => 'https://developers.google.com/search/docs/crawling-indexing/verifying-googlebot',
        ],
        'google-user-triggered-agents' => [
            'operator' => 'Google',
            'url' => 'https://developers.google.com/static/crawling/ipranges/user-triggered-agents.json',
            'format' => 'json',
            'docs' => 'https://developers.google.com/search/docs/crawling-indexing/google-user-triggered-fetchers',
        ],
        'bingbot' => [
            'operator' => 'Microsoft',
            'url' => 'https://www.bing.com/toolbox/bingbot.json',
            'format' => 'json',
            'docs' => 'https://blogs.bing.com/webmaster/2012/08/31/how-to-verify-that-bingbot-is-bingbot',
        ],
        'openai-gptbot' => [
            'operator' => 'OpenAI',
            'url' => 'https://openai.com/gptbot.json',
            'format' => 'json',
            'docs' => 'https://developers.openai.com/api/docs/bots',
        ],
        'openai-searchbot' => [
            'operator' => 'OpenAI',
            'url' => 'https://openai.com/searchbot.json',
            'format' => 'json',
            'docs' => 'https://developers.openai.com/api/docs/bots',
        ],
        'openai-chatgpt-user' => [
            'operator' => 'OpenAI',
            'url' => 'https://openai.com/chatgpt-user.json',
            'format' => 'json',
            'docs' => 'https://developers.openai.com/api/docs/bots',
        ],
        'openai-adsbot' => [
            'operator' => 'OpenAI',
            'url' => 'https://openai.com/adsbot.json',
            'format' => 'json',
            'docs' => 'https://developers.openai.com/api/docs/bots',
        ],
        'anthropic-bots' => [
            'operator' => 'Anthropic',
            'url' => 'https://claude.com/crawling/bots.json',
            'format' => 'json',
            'docs' => 'https://support.claude.com/en/articles/8896518',
        ],
        'anthropic-claude-agent' => [
            'operator' => 'Anthropic',
            'url' => 'https://claude.com/.well-known/sail',
            'format' => 'sail',
            'service' => 'Claude-Agent',
            'docs' => 'https://support.claude.com/en/articles/18234133',
        ],
        'apple-applebot' => [
            'operator' => 'Apple',
            'url' => 'https://search.developer.apple.com/applebot.json',
            'format' => 'json',
            'docs' => 'https://support.apple.com/en-us/119829',
        ],
        'perplexity-bot' => [
            'operator' => 'Perplexity',
            'url' => 'https://www.perplexity.ai/perplexitybot.json',
            'format' => 'json',
            'docs' => 'https://docs.perplexity.ai/guides/bots',
        ],
        'perplexity-user' => [
            'operator' => 'Perplexity',
            'url' => 'https://www.perplexity.ai/perplexity-user.json',
            'format' => 'json',
            'docs' => 'https://docs.perplexity.ai/guides/bots',
        ],
        'duckduckgo-duckduckbot' => [
            'operator' => 'DuckDuckGo',
            'url' => 'https://duckduckgo.com/duckduckbot.json',
            'format' => 'json',
            'docs' => 'https://duckduckgo.com/duckduckgo-help-pages/results/duckduckbot',
        ],
        'duckduckgo-duckassistbot' => [
            'operator' => 'DuckDuckGo',
            'url' => 'https://duckduckgo.com/duckassistbot.json',
            'format' => 'json',
            'docs' => 'https://duckduckgo.com/duckduckgo-help-pages/results/duckassistbot',
        ],
        'commoncrawl-ccbot' => [
            'operator' => 'Common Crawl',
            'url' => 'https://index.commoncrawl.org/ccbot.json',
            'format' => 'json',
            'docs' => 'https://commoncrawl.org/ccbot',
        ],
        'amazon-amazonbot' => [
            'operator' => 'Amazon',
            'url' => 'https://developer.amazon.com/amazonbot/ip-addresses/',
            'format' => 'html',
            'docs' => 'https://developer.amazon.com/amazonbot',
        ],
        'amazon-searchbot' => [
            'operator' => 'Amazon',
            'url' => 'https://developer.amazon.com/amazonbot/searchbot-ip-addresses/',
            'format' => 'html',
            'docs' => 'https://developer.amazon.com/amazonbot',
        ],
        'amazon-user' => [
            'operator' => 'Amazon',
            'url' => 'https://developer.amazon.com/amazonbot/live-ip-addresses/',
            'format' => 'html',
            'docs' => 'https://developer.amazon.com/amazonbot',
        ],
        'mistral-user' => [
            'operator' => 'Mistral AI',
            'url' => 'https://mistral.ai/mistralai-user-ips.json',
            'format' => 'json',
            'docs' => 'https://docs.mistral.ai/robots',
        ],
        'mistral-index' => [
            'operator' => 'Mistral AI',
            'url' => 'https://mistral.ai/mistralai-index-ips.json',
            'format' => 'json',
            'docs' => 'https://docs.mistral.ai/robots',
        ],
    ];

    private const GOOGLE_COMMON = ['operator' => 'Google', 'sources' => ['google-common-crawlers'], 'dns' => ['googlebot.com'], 'docs' => 'https://developers.google.com/search/docs/crawling-indexing/verifying-googlebot'];

    private const GOOGLE_SPECIAL = ['operator' => 'Google', 'sources' => ['google-special-crawlers'], 'dns' => ['google.com'], 'docs' => 'https://developers.google.com/search/docs/crawling-indexing/verifying-googlebot'];

    // Not all of googleusercontent.com: any Google Cloud VM resolves there.
    private const GOOGLE_USER_TRIGGERED = ['operator' => 'Google', 'sources' => ['google-user-triggered-fetchers', 'google-user-triggered-fetchers-google'], 'dns' => ['gae.googleusercontent.com', 'google.com'], 'docs' => 'https://developers.google.com/search/docs/crawling-indexing/verifying-googlebot'];

    /**
     * Bot name => how to verify it. "dns" lists the domains a reverse lookup
     * must end in (the forward lookup must then give the same IP back).
     *
     * @var array<string, array{operator: string, sources: list<string>, dns: list<string>, docs: string}>
     */
    public const BOTS = [
        // Google: https://developers.google.com/search/docs/crawling-indexing/verifying-googlebot
        'Googlebot' => self::GOOGLE_COMMON,
        'Google-InspectionTool' => self::GOOGLE_COMMON,
        'GoogleOther' => self::GOOGLE_COMMON,
        'Storebot-Google' => self::GOOGLE_COMMON,
        'Google-CloudVertexBot' => self::GOOGLE_COMMON,
        'AdsBot-Google' => self::GOOGLE_SPECIAL,
        'Mediapartners-Google' => self::GOOGLE_SPECIAL,
        'APIs-Google' => self::GOOGLE_USER_TRIGGERED,
        'FeedFetcher-Google' => self::GOOGLE_USER_TRIGGERED,
        'Google-Read-Aloud' => self::GOOGLE_USER_TRIGGERED,
        'Google-Site-Verification' => self::GOOGLE_USER_TRIGGERED,
        'Google-GeminiNotebook' => self::GOOGLE_USER_TRIGGERED,
        'Google-NotebookLM' => self::GOOGLE_USER_TRIGGERED,
        'Google-Agent' => ['operator' => 'Google', 'sources' => ['google-user-triggered-agents'], 'dns' => [], 'docs' => 'https://developers.google.com/search/docs/crawling-indexing/google-user-triggered-fetchers'],

        // Microsoft: reverse DNS in search.msn.com, and the bingbot.json list Bing publishes on bing.com
        'Bingbot' => ['operator' => 'Microsoft', 'sources' => ['bingbot'], 'dns' => ['search.msn.com'], 'docs' => 'https://blogs.bing.com/webmaster/2012/08/31/how-to-verify-that-bingbot-is-bingbot'],

        // OpenAI: https://developers.openai.com/api/docs/bots
        'GPTBot' => ['operator' => 'OpenAI', 'sources' => ['openai-gptbot'], 'dns' => [], 'docs' => 'https://developers.openai.com/api/docs/bots'],
        'OAI-SearchBot' => ['operator' => 'OpenAI', 'sources' => ['openai-searchbot'], 'dns' => [], 'docs' => 'https://developers.openai.com/api/docs/bots'],
        'ChatGPT-User' => ['operator' => 'OpenAI', 'sources' => ['openai-chatgpt-user'], 'dns' => [], 'docs' => 'https://developers.openai.com/api/docs/bots'],
        'OAI-AdsBot' => ['operator' => 'OpenAI', 'sources' => ['openai-adsbot'], 'dns' => [], 'docs' => 'https://developers.openai.com/api/docs/bots'],

        // Anthropic: https://support.claude.com/en/articles/8896518 and /18234133
        'ClaudeBot' => ['operator' => 'Anthropic', 'sources' => ['anthropic-bots'], 'dns' => [], 'docs' => 'https://support.claude.com/en/articles/8896518'],
        'Claude-User' => ['operator' => 'Anthropic', 'sources' => ['anthropic-bots'], 'dns' => [], 'docs' => 'https://support.claude.com/en/articles/8896518'],
        'Claude-SearchBot' => ['operator' => 'Anthropic', 'sources' => ['anthropic-bots'], 'dns' => [], 'docs' => 'https://support.claude.com/en/articles/8896518'],
        'Claude-Agent' => ['operator' => 'Anthropic', 'sources' => ['anthropic-claude-agent'], 'dns' => [], 'docs' => 'https://support.claude.com/en/articles/18234133'],

        // Apple: https://support.apple.com/en-us/119829
        'Applebot' => ['operator' => 'Apple', 'sources' => ['apple-applebot'], 'dns' => ['applebot.apple.com'], 'docs' => 'https://support.apple.com/en-us/119829'],

        // Perplexity: https://docs.perplexity.ai/guides/bots
        'PerplexityBot' => ['operator' => 'Perplexity', 'sources' => ['perplexity-bot'], 'dns' => [], 'docs' => 'https://docs.perplexity.ai/guides/bots'],
        'Perplexity-User' => ['operator' => 'Perplexity', 'sources' => ['perplexity-user'], 'dns' => [], 'docs' => 'https://docs.perplexity.ai/guides/bots'],

        // DuckDuckGo: https://duckduckgo.com/duckduckgo-help-pages/results/duckduckbot and /duckassistbot
        'DuckDuckBot' => ['operator' => 'DuckDuckGo', 'sources' => ['duckduckgo-duckduckbot'], 'dns' => [], 'docs' => 'https://duckduckgo.com/duckduckgo-help-pages/results/duckduckbot'],
        'DuckAssistBot' => ['operator' => 'DuckDuckGo', 'sources' => ['duckduckgo-duckassistbot'], 'dns' => [], 'docs' => 'https://duckduckgo.com/duckduckgo-help-pages/results/duckassistbot'],

        // Common Crawl: https://commoncrawl.org/ccbot
        'CCBot' => ['operator' => 'Common Crawl', 'sources' => ['commoncrawl-ccbot'], 'dns' => ['crawl.commoncrawl.org'], 'docs' => 'https://commoncrawl.org/ccbot'],

        // Amazon: https://developer.amazon.com/amazonbot
        'Amazonbot' => ['operator' => 'Amazon', 'sources' => ['amazon-amazonbot'], 'dns' => [], 'docs' => 'https://developer.amazon.com/amazonbot'],
        'Amzn-SearchBot' => ['operator' => 'Amazon', 'sources' => ['amazon-searchbot'], 'dns' => [], 'docs' => 'https://developer.amazon.com/amazonbot'],
        'Amzn-User' => ['operator' => 'Amazon', 'sources' => ['amazon-user'], 'dns' => [], 'docs' => 'https://developer.amazon.com/amazonbot'],

        // Mistral AI: https://docs.mistral.ai/robots (no list for MistralAI-Training)
        'MistralAI-User' => ['operator' => 'Mistral AI', 'sources' => ['mistral-user'], 'dns' => [], 'docs' => 'https://docs.mistral.ai/robots'],
        'MistralAI-Index' => ['operator' => 'Mistral AI', 'sources' => ['mistral-index'], 'dns' => [], 'docs' => 'https://docs.mistral.ai/robots'],

        // Yandex: https://yandex.com/support/webmaster/robot-workings/check-yandex-robots.html
        'YandexBot' => ['operator' => 'Yandex', 'sources' => [], 'dns' => ['yandex.ru', 'yandex.net', 'yandex.com'], 'docs' => 'https://yandex.com/support/webmaster/robot-workings/check-yandex-robots.html'],
    ];

    /**
     * @return array{operator: string, sources: list<string>, dns: list<string>, docs: string}|null
     */
    public static function forBot(?string $name): ?array
    {
        return $name === null ? null : (self::BOTS[$name] ?? null);
    }
}
