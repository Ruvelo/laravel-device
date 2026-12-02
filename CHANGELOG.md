# Changelog

All notable changes to this project are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project uses
[Semantic Versioning](https://semver.org/).

## [Unreleased]

### Added

- AI bots published by their operators since 1.0.0: Claude-Agent and Google-Agent (browsers an AI agent drives for a person), Google-GeminiNotebook (NotebookLM's new name), Amzn-SearchBot and Amzn-User, Meta-WebIndexer, MistralAI-Index and MistralAI-Training, as AI search, assistant or crawler.
- OAI-AdsBot and Meta-ExternalAds, filed under `Search` with AdsBot-Google.
- Tests on PHP 8.5, and a weekly CI run.
- Bot verification: `Device::bot()` and `$request->bot()` return a `Bots\Bot` whose `isVerified()` is true, false (an impostor) or null (no published method, or ranges not synced), with details in `verification()`. Checks the IP ranges Google, Microsoft (Bingbot), OpenAI, Anthropic, Apple, Perplexity, DuckDuckGo, Common Crawl, Amazon and Mistral AI publish, IPv4 and IPv6, and, when `bots.verification.dns` is on, reverse + forward DNS (Google, Bing, Apple, Common Crawl, Yandex), cached. No network call during a request unless DNS is on.
- `php artisan device:sync-bot-ranges` downloads those ranges into `storage/app/device-bot-ranges.php`; schedule it weekly. A failed download keeps the previous ranges.
- AI crawler rules: the `device.ai` middleware (`Http\Middleware\ApplyAiRules`) allows, blocks (403) or throttles (429, per bot) bots by category (`ai-crawler`, `ai-search`, `ai-assistant`, `search`, `others`...) or name, and with `ai.only_verified` blocks bots that fail verification. Everything is allowed by default.
- `php artisan device:robots` prints or writes `robots.txt` rules from the same config, with the tokens operators document (Google-Extended, Applebot-Extended, bingbot...), and `--llms` an `llms.txt` stub. `ai.routes` serves both.
- `Ruvelo\Device\Testing\FakeDns` for tests, and the `Bots\DnsResolver` interface to swap the resolver.
- `bots` and `ai` config keys, documented in the published config.

### Changed

- Requests from Claude-Agent and Google-Agent are now bots (`ai-assistant`). They used to be read as the Chrome they run on; `@bot` and `isBot` now match them.

## [1.0.0] - 2026-10-08

First release.

### Added

- `$request->device()` and `Device::fromRequest()` / `Device::fromUserAgent()`, returning an immutable `Device`: `type` (`DeviceType` enum: desktop, phone, tablet, tv, console, wearable, bot, unknown), `browser`, `os` and `engine` with versions, `brand` and `model`, `isBot`, `botName`, `botCategory`, `languages`, `usedClientHints` and `mightBeIpad`. JSON-serialisable, with `toArray()` and `fromArray()`.
- Own, ordered rule tables for browsers (including Samsung Internet, Brave, Yandex, DuckDuckGo, in-app browsers and Android web views), operating systems (Windows 7 to 11, macOS, iOS, iPadOS, Android, Fire OS, HarmonyOS, Chrome OS, Linux distributions, KaiOS...), engines, TVs, consoles, wearables and Android makers.
- Bot detection with categories: search, AI crawler, AI search, AI assistant, link preview, SEO, monitoring, feed, archiver and HTTP tools. GPTBot, ChatGPT-User, OAI-SearchBot, ClaudeBot, Claude-User, Claude-SearchBot, PerplexityBot, Google-Extended, Bytespider, CCBot, Meta-ExternalAgent, Amazonbot and others.
- User-Agent Client Hints: `Sec-CH-UA`, `-Mobile`, `-Platform`, `-Platform-Version`, `-Model`, `-Full-Version-List` and `-Form-Factors` override the frozen User-Agent where they're more reliable (Windows 11, Brave, real Android models and versions, full browser versions).
- `RequestClientHints` middleware (`device.hints`) sending `Accept-CH` and, optionally, `Critical-CH`.
- iPadOS desktop-mode handling: iOS browsers' tokens in a Mac User-Agent, the `mightBeIpad` flag, and the `@detectIpad` directive with its cookie (excluded from cookie encryption, CSP nonce aware). Safari's frozen iOS 18.6 version is corrected from its `Version/` token.
- Blade directives `@mobile`, `@phone`, `@tablet`, `@desktop`, `@bot` and `@device(...)`, with `@else` and `@unless` forms.
- `ShareDevice` middleware (`device.share`) sharing `$device` with every view.
- `Ruvelo\Device\Agent`, the `Agent` facade and alias: a drop-in replacement for jenssegers/agent's API, passing its test suite unchanged, with exact browser checks (`isChrome()` is false on Edge) and `toDevice()` to reach the typed API. Scoped per request, so it's safe under Octane.
- Bounded in-memory cache of parsed answers, and an optional Laravel cache store.
- Amazon CloudFront `CloudFront-Is-*-Viewer` headers.
- `Ruvelo\Device\Testing\UserAgents`: real User-Agents for host-app tests.
- `InvalidDeviceType` and `UnknownMethod` exceptions, both implementing `DeviceException`.
- Laravel Boost guidelines (`resources/boost/guidelines/core.blade.php`).

[Unreleased]: https://github.com/Ruvelo/laravel-device/compare/v1.0.0...HEAD
[1.0.0]: https://github.com/Ruvelo/laravel-device/releases/tag/v1.0.0
