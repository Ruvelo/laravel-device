# Changelog

All notable changes to this project are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project uses
[Semantic Versioning](https://semver.org/).

## [Unreleased]

## [1.4.0] - 2026-12-26

### Added

- **Translations** for the Pulse card: its title, period, totals, headings and row labels go through `device::pulse`; `php artisan vendor:publish --tag=device-lang` to translate them. English is unchanged.

### Changed

- The Blade directives (`@mobile`, `@bot`, `@device`, `@detectIpad`…) are registered when Blade is first resolved, not at boot, so requests and jobs that render no view don't load the Blade compiler for them. Nothing changes in views.
- The README, the config file and `SystemDnsResolver` now say that DNS verification (off by default) has no timeout of its own: lookups wait as long as the system resolver, so a slow DNS server can hold a request for several seconds per uncached IP. They say how to bound it (a local caching resolver, `options timeout:1 attempts:1`, or your own `DnsResolver`). Answers, misses included, are still cached for a day.

## [1.3.0] - 2026-12-24

### Added

- `Device::formFactor()`: the kind of hardware the User-Agent describes. For people it's the `type`; for bots it's the device the bot says it is (`Phone` for Googlebot Smartphone, AdsBot-Google-Mobile, Applebot's iPhone crawler and Lighthouse's mobile run; `Unknown` for bots that don't say). In JSON it's `bot.form_factor`, only for bots that say.

- In-app browsers: the Google app on iOS (`Google App`), X (`Twitter`, as its app still calls itself), Threads, Pinterest, NAVER, KakaoTalk and the Daum app. They were `Safari`, `iOS WebView`, `Android WebView` or, for Pinterest and Daum, bots.

- `Agent::getCrawlerDetect()`, which jenssegers/agent had: a small stand-in for `Jaybizzle\CrawlerDetect` with `isCrawler($userAgent)` and `getMatches()`, over this package's bot list. It threw `UnknownMethod`.
- Mobile Detect 2 methods jenssegers/agent inherited, where they're one line: `getScriptVersion()` (Mobile Detect 4's version), `getUaHttpHeaders()`, `getMobileHeaders()`, `checkHttpHeadersForMobile()`, `getCfHeaders()`, `prepareVersionNo()`, and jenssegers/agent's `getDetectionRulesExtended()`. The README lists every method of both, with what to use for the few that are gone (`mobileGrade()`, `setDetectionType()`, `setCfHeaders()`, `getUserAgents()`, `getUtilities()`, `getMobileDetectionRules()`).
- `device-migrate` points out calls to `getCrawlerDetect()` and to those missing methods.
- Testing helpers: the `Testing\InteractsWithDevice` trait, with `asDevice($userAgent, $hints)` and `asBot('GPTBot')` for feature tests, and more real User-Agents in `Testing\UserAgents` (`GOOGLEBOT_SMARTPHONE`, `CHROME_IPHONE`, `INSTAGRAM_IPHONE`, `FIREFOX_ANDROID`, `APPLEBOT`, `OAI_SEARCHBOT`, `CLAUDE_USER`, `PERPLEXITYBOT`, `FACEBOOK_PREVIEW`, `HEADLESS_CHROME`) with `UserAgents::bot($name)`.
- `php artisan device:explain "<user-agent>"` shows what a User-Agent is detected as and which rule decided each part: the bot rule, category and operator, the browser and system rules, the Client Hints used or ignored and why, and the reason for the device type. `--hint=Name=value` adds request headers, `--json` prints JSON. `Detector::explain()` returns the same.
- `php artisan device:analyze access.log` reads an nginx or Apache access log (combined format, `.gz` too) and shows the share of people, search engines, AI crawlers and other bots, with the top AI crawlers, bots, browsers and systems; `--json` for JSON, `--top=` for longer lists. It streams the log (about 4 MB of memory for any size) and makes no network calls: claimed bots are checked only against IP ranges already synced, and reported as verified or not.
- `ai.robots.content_signal` adds a [Content Signals](https://contentsignals.org) line to the generated robots.txt (`Content-Signal: search=yes, ai-input=yes, ai-train=no`). Off by default.
- `php bin/benchmark` times detection on the test User-Agents (not run in CI, and not shipped in the Composer package).

### Changed

- Bot list 2026.12.24: 37 bots their operators have published since 1.2.0, cross-checked against the ai.robots.txt list.
  - AI crawlers: DeepSeekBot, QwenBot, ERNIEBot, KimiBot, MoonshotBot, GrokBot, xAI-Grok, LAIONDownloader, Brightbot, bedrockbot, FirecrawlAgent, ICC-Crawler, Cotoyogi, SBIntuitionsBot, Factset_spyderbot.
  - AI search: Kimi-SearchBot, ExaSearchBot, amazon-kendra, Cloudflare-AutoRAG, atlassian-bot.
  - AI assistants and agents: Kimi-User, TongyiBot, YiyanBot, DoubaoBot, GoogleAgent-URLContext, GoogleAgent-Mariner, Manus-User, kagi-fetcher, AmazonBuyForMe, NovaAct, KlaviyoAIBot, ElevenlabsBot.
  - Search: Bravebot. HTTP clients: Cloudflare Browser Rendering, Lightpanda.

  Most were already recognised as bots, as `Other`; they now have their own name and category, so `device.ai` policies and `device:robots` apply to them. Apps on 1.1.0 or later get the list without upgrading through `php artisan device:update`.

- A bot list is checked against about 30 more real visitors (browsers, in-app browsers, apps, TVs, consoles) that it must not take for bots, when `device:update` downloads it and again when a stored list newer than the built-in one is loaded (once per file content where there's a cache: the check takes about half a millisecond). A stored list that fails, because the file changed or was damaged since, is not used: detection keeps the built-in list, a warning is logged (once a day where there's a cache), and `device:update --status` says why.

- Faster bot matching: the bot list is matched as a few combined regular expressions instead of one `preg_match()` per rule, with exactly the same answers (a test compares the two). On a Raspberry Pi 5 a visitor who isn't a bot went from about 60 µs to 16 µs in `Bots::match()`, and parsing a new User-Agent from about 110 µs to 70 µs.
- `Agent::device()` remembers its answer per User-Agent, like the rest of the detection; asking again went from about 260 µs to 3 µs.

### Fixed

- The Pinterest app (`[Pinterest/iOS]`, `[Pinterest/Android]`) and the Daum app (`DaumApps/`) were bots (Pinterestbot and Daum's crawler). The bot patterns now need the crawlers' version: `Pinterestbot/1.0`, `Pinterest/0.2`, `Daum/4.1`, `Daumoa/4.0`. Bot list version 2026.12.24.
- Client Hints renamed in-app browsers: Instagram, Facebook, TikTok and the others on Android became `Android WebView`, the brand their web view sends. When an in-app browser is recognised, the User-Agent's name is kept now, and an `Android WebView` brand counts as generic, like `Chromium`. Electron apps (Slack, VS Code), which send only `Chromium`, stay `Chrome` as their User-Agent says.
- A phone whose model name contains "bot", like `ROBOT-X1`, was an unlisted bot. The catch-all for things calling themselves a bot, crawler or spider now skips the Android model, as it already skipped CUBOT.
- Android User-Agents with no browser in them, such as Dalvik's (`Dalvik/2.1.0 (Linux; U; Android 13; SM-A536B ...)`, sent by apps), were tablets, because Android browsers drop "Mobile" on tablets and apps don't say it at all. Mobile Detect's lists of models decide now, as they did in jenssegers/agent: mostly phones.
- With `cache.store` set, answers cached by 1.0 were still served after upgrading to 1.1 and 1.2, whose rules changed: `Detector::RULES_VERSION` had stayed at 1.0.0. It's 1.3.0 now, a test pins it to a hash of the detection code so it can't be forgotten again, and cache keys also include Mobile Detect's version, which answers for the long tail.
- Bots with a phone's User-Agent are mobile again in the `Agent`, as in jenssegers/agent: for Googlebot Smartphone `isMobile()` and `isPhone()` are true and `deviceType()` is "phone". They were false and "robot". `isRobot()` and `robot()` are unchanged, `isDesktop()` stays false for every bot, and the typed `Device` keeps `type` = `Bot` (use `formFactor()`).

- `Agent::version()`, `is()` and `match()` take `false` and `null` again, as jenssegers/agent did, and answer `false`. Under `declare(strict_types=1)`, `$agent->version($agent->browser())` threw a `TypeError` when there was no browser.
- `Agent::is($key, $userAgent, $httpHeaders)` uses the User-Agent and headers it's given, as Mobile Detect does; it ignored them. `isMobile()`, `isTablet()`, `isPhone()` and `isDesktop()` now read the `$httpHeaders` they're given too (their Client Hints included). Unlike Mobile Detect, the agent itself isn't changed: the arguments count for that answer only.
- `Agent::setUserAgent(null)` reads the User-Agent from the headers again, as documented; it kept the last one set. `setHttpHeaders()` resets the User-Agent from the new headers, as Mobile Detect does, so headers without one no longer leave the previous User-Agent behind.
- `Agent::robot()` returned names with a trailing slash for bots matched with their version separator: `Curl/`, `WhatsApp/`, `Okhttp/`. It now returns `Curl`, `WhatsApp`, `Okhttp`, as crawler-detect's match did for jenssegers/agent.
- Client Hints were dropped when a proxy added a second User-Agent header (`X-Original-User-Agent`, `X-Device-User-Agent`...): the `Agent` joins them, as Mobile Detect does, and then took the joined string for some other browser's.

## [1.2.2] - 2026-12-16

### Fixed

- Samsung TVs from 2020 on (Tizen 5.5 and later) had no browser: their User-Agent gives the Chromium version and the Tizen version ("94.0.4606.31/7.0") and no browser name. They're now `Tizen Browser`, versioned like the TV's Tizen, on the Blink engine at that Chromium version. jenssegers/agent called them Safari.
- Older Samsung TVs (Tizen 2.3 to 5.0) and Samsung's Tizen phones were `Safari`, as in jenssegers/agent. They're `Tizen Browser` now too. Samsung Internet on a TV or a watch is still `Samsung Internet`.

## [1.2.1] - 2026-12-16

### Fixed

- `vendor/bin/device-migrate` and `php artisan device:migrate` rewrote files without being asked when no one could answer (no terminal, or `--no-interaction`), because Symfony then takes the question's default, "yes". They now write nothing and exit with 1 unless `--force` is given. An answer piped in still counts.
- The migration now also points out the `is()` calls whose answers changed: `is('Chrome')`, `is('Safari')` and `is('Mozilla')`, which jenssegers/agent answered by searching the User-Agent for the word; `is('mobile')`, `is('desktop')`, `is('tablet')`, `is('phone')`, `is('robot')` and `is('wearable')`, which it always answered false; `is('tv')`, `is('watch')` and `is('bot')`; and the magic `isMozilla()`, `isTv()`, `isWatch()`, `isWearable()` and `isBot()`.

## [1.2.0] - 2026-12-16

### Added

- `vendor/bin/device-migrate` and `php artisan device:migrate` move an app from jenssegers/agent: they rewrite `Jenssegers\Agent\Agent` and `Jenssegers\Agent\Facades\Agent` in PHP and Blade files (imports, `new`, `::class`, `@inject`, docblocks, the `config/app.php` alias), remove `Jenssegers\Agent\AgentServiceProvider` from provider lists, and point out the calls whose answers changed on purpose (`isChrome()`, `isSafari()`, `isDesktop()`, `deviceType()`, `browser()`, `robot()`), `Jaybizzle\CrawlerDetect` and `Mobile_Detect` uses that came with jenssegers/agent's dependencies, and anything left to change by hand. `--dry-run`, `--path=` and `--force`. The bin script doesn't boot Laravel, so it works while the app still names the old provider.

## [1.1.0] - 2026-12-03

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
- Client Hints: `Sec-CH-UA-Arch` and `Sec-CH-UA-Bitness` are read into the new `Device::$architecture` ("x86", "arm") and `Device::$bitness` ("64"), which appear in `toArray()` / JSON only when the browser sent them.
- `client_hints.send` (`DEVICE_CLIENT_HINTS_SEND`, off by default) appends the `device.hints` middleware to the `web` group, and `RequestClientHints::apply($response, $hints, $critical)` adds `Accept-CH` / `Critical-CH` to any response.
- Insights (opt-in, `DEVICE_INSIGHTS`): daily counts of humans, each bot category and unidentifiable requests, in the cache or one small `device_insights` table (`--tag=device-migrations`), with sampling and expiry. Nothing personal is stored. Read them with `php artisan device:report`, `Insights::report()`, a Laravel Pulse card (`<livewire:device.insights />`) or a Filament widget (`Integrations\Filament\InsightsWidget`); Pulse and Filament are suggested, not required. Bots are split into verified and unverified with the bot verification above once ranges are synced or DNS is on (`insights.verify_bots`, on by default); `Insights::verifyBotsUsing()` swaps in your own check.
- `php artisan device:update` downloads the bot list published in this repository (`resources/bots.json`), checks its SHA-256 checksum, schema, patterns and known User-Agents, and stores it; it's used while newer than the built-in list and falls back to it on any problem. It never runs unless scheduled. `--status`, `--reset`, `--force` and `--url` options.
- `bot_list` and `insights` config sections, and the `device.insights` middleware alias.
- `InvalidBotList` exception.

### Changed

- The built-in bot list and downloaded lists share one versioned format (`Detection\BotList`). `Bots::rules()` returns the list in use; the built-in one is `Bots::builtInRules()`. `composer bots` exports it to `resources/bots.json`, and a test keeps the two in sync.
- Cached answers are also keyed by the bot list's version, so they're recomputed once after upgrading and whenever a newer list is downloaded.
- Requests from Claude-Agent and Google-Agent are now bots (`ai-assistant`). They used to be read as the Chrome they run on; `@bot` and `isBot` now match them.

### Fixed

- `Sec-CH-UA` GREASE brands with leading punctuation, such as `"(Not(A:Brand"` from MDN's examples, are ignored like the others. A browser sending only that and `"Chromium"` was named "(Not(A:Brand"; it's now "Chromium".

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

[Unreleased]: https://github.com/Ruvelo/laravel-device/compare/v1.4.0...HEAD
[1.4.0]: https://github.com/Ruvelo/laravel-device/compare/v1.3.0...v1.4.0
[1.3.0]: https://github.com/Ruvelo/laravel-device/compare/v1.2.2...v1.3.0
[1.2.2]: https://github.com/Ruvelo/laravel-device/compare/v1.2.1...v1.2.2
[1.2.1]: https://github.com/Ruvelo/laravel-device/compare/v1.2.0...v1.2.1
[1.2.0]: https://github.com/Ruvelo/laravel-device/compare/v1.1.0...v1.2.0
[1.1.0]: https://github.com/Ruvelo/laravel-device/compare/v1.0.0...v1.1.0
[1.0.0]: https://github.com/Ruvelo/laravel-device/releases/tag/v1.0.0
