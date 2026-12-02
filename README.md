<p align="center">
  <a href="https://ruvelo.github.io/laravel-device/"><img src="art/banner.png" alt="Laravel Device: know who's on the other end" width="100%"></a>
</p>

<p align="center">
  <a href="https://ruvelo.github.io/laravel-device/"><strong>Live demo</strong></a> &nbsp;&nbsp;&nbsp;
  <a href="#configuration"><strong>Configuration</strong></a> &nbsp;&nbsp;&nbsp;
  <a href="#verifying-bots"><strong>Bot verification</strong></a> &nbsp;&nbsp;&nbsp;
  <a href="#for-developers"><strong>Developer guide</strong></a> &nbsp;&nbsp;&nbsp;
  <a href="CHANGELOG.md"><strong>Changelog</strong></a>
</p>

<p align="center">
  <a href="https://github.com/Ruvelo/laravel-device/actions/workflows/tests.yml"><img src="https://github.com/Ruvelo/laravel-device/actions/workflows/tests.yml/badge.svg" alt="Tests"></a>
  <img src="https://img.shields.io/badge/Laravel-12%20%7C%2013-3d4eff" alt="Laravel 12 | 13">
  <img src="https://img.shields.io/badge/PHP-8.3%2B-3d4eff" alt="PHP 8.3+">
  <img src="https://img.shields.io/badge/PHPStan-level%208-3d4eff" alt="PHPStan level 8">
  <a href="LICENSE"><img src="https://img.shields.io/badge/license-MIT-3d4eff" alt="MIT license"></a>
</p>

# Laravel Device

**Know who's on the other end.** Phones, tablets, TVs, consoles and watches; browsers, operating systems and engines; search engines, link previews and AI crawlers. It reads User-Agent Client Hints, so Windows 11, Brave and real Android models show up as they are.

It also checks that a bot is who it says it is, against the IP ranges and DNS names its operator publishes, and lets you allow, block or throttle AI crawlers by category, with a matching `robots.txt`.

It's the maintained successor to [jenssegers/agent](https://github.com/jenssegers/agent), which has had no release since June 2020. The `Agent` class keeps its method names and answers, so switching is a change of import.

```
composer require ruvelo/laravel-device
```

Then ask: `$request->device()`. Or see what it makes of 34 real visitors in the [live demo](https://ruvelo.github.io/laravel-device/) first.

## A quick tour

<img src="art/screenshot-table.png" alt="A table of real User-Agents with the device type, browser, operating system and bot the package detected for each">

**One typed answer per visitor.** `$request->device()` gives you an immutable object: the device type as an enum, browser and system with versions, the engine, the maker and model when the browser tells, and what kind of bot it is, if it is one.

```php
$device = $request->device();

$device->type;               // DeviceType::Phone
$device->browser->name;      // "Samsung Internet"
$device->os->atLeast(15);    // true
$device->model;              // "SM-S938B"
$device->isAiBot();          // false
```

<img src="art/screenshot-migration.png" alt="The migration guide: change the import from Jenssegers to Ruvelo, and a table mapping old methods to the typed API">

**Is that really Googlebot?** Anyone can send its User-Agent. Ask the operator's published IP ranges instead, and decide what AI crawlers may do in one place:

```php
Device::bot()->isVerified();     // true, false for an impostor, null when it can't be told

// config/device.php
'ai' => ['policies' => ['ai-crawler' => 'block', 'ai-assistant' => 'throttle:30'], 'only_verified' => true],
```

**Moving from jenssegers/agent is one line.** Same methods, same return values, its own test suite passing. Then move to the typed API at your own pace.

<table>
  <tr>
    <td width="50%"><img src="art/screenshot-dark.png" alt="The demo in dark mode"></td>
    <td width="50%"><img src="art/screenshot-mobile.png" alt="The demo at phone width"></td>
  </tr>
  <tr>
    <td>The demo is <strong>rendered by the package</strong> at build time, light and dark.</td>
    <td>It's also a quick way to check a User-Agent: <strong>every row is a real one.</strong></td>
  </tr>
</table>

## Features

- **Device types**: desktop, phone, tablet, TV, games console, wearable, bot or unknown, as a `DeviceType` enum. TVs and consoles are no longer "desktops".
- **Browsers**: Chrome, Edge, Firefox, Safari, Opera, Samsung Internet, Brave, Vivaldi, Yandex, DuckDuckGo, UC, Silk, Huawei, MIUI and others, plus in-app browsers (Instagram, Facebook, TikTok, WeChat) and Android web views. Edge and the other Chromium browsers are never mistaken for Chrome.
- **Operating systems**: Windows (10 vs 11 with Client Hints), macOS, iOS, iPadOS, Android, Fire OS, HarmonyOS, Chrome OS, Linux distributions, KaiOS, Tizen, webOS and more, with versions.
- **Engines**: Blink, WebKit, Gecko, EdgeHTML, Trident, Presto.
- **Maker and model** for Android phones and tablets, iPhones, iPads, Macs, TVs and consoles, when the User-Agent or Client Hints give it away.
- **Bots, sorted by what they're for**: search engines, AI training crawlers, AI search, AI assistants fetching for a person, link previews, SEO tools, monitors, feed readers, archivers and HTTP clients. GPTBot, ClaudeBot, PerplexityBot, Google-Extended, Bytespider, CCBot, Meta-ExternalAgent and friends included.
- **Bot verification**: `Device::bot()->isVerified()` checks Googlebot, Bingbot, GPTBot, ClaudeBot, Applebot, PerplexityBot, CCBot, Amazonbot and others against the IP ranges their operators publish (synced weekly by a command), and optionally by reverse and forward DNS. No network call during a request unless you turn DNS on.
- **AI crawler rules**: allow, block (403) or throttle (429) training crawlers, AI search, AI assistants and search engines by category or by name, and block bots that fail verification, with the `device.ai` middleware. `php artisan device:robots` writes the matching `robots.txt` (with the tokens operators document, such as Google-Extended) and an `llms.txt` stub.
- **User-Agent Client Hints**: `Sec-CH-UA`, `-Mobile`, `-Platform`, `-Platform-Version`, `-Model`, `-Full-Version-List` and `-Form-Factors`, used when present, plus a middleware that asks browsers for them.
- **iPads that pretend to be Macs**: recognised when the browser gives it away, and flagged as "might be an iPad" when it doesn't. An optional one-line script settles it.
- **Blade directives**: `@mobile`, `@phone`, `@tablet`, `@desktop`, `@bot`, `@device('tv', 'console')`, each with its `@else` and `@unless` forms.
- **Fast**: about 50 µs to parse a new User-Agent, and each answer is remembered for the rest of the process (or in your cache store, if you like).
- **Small**: one runtime dependency, [Mobile Detect](https://github.com/serbanghita/Mobile-Detect), for the long tail of phones and tablets.
- **Drop-in for jenssegers/agent**: `Ruvelo\Device\Agent`, the `Agent` facade and alias, magic `isIphone()` methods and all.

## Requirements

| Laravel | PHP | Tested in CI |
|---|---|---|
| 12 (12.4.1+) | 8.3, 8.4, 8.5 | yes |
| 13 | 8.3, 8.4, 8.5 | yes |

Bot verification needs no extension: `device:sync-bot-ranges` needs outbound HTTPS to the operators' sites, and the optional DNS checks use PHP's own resolver.

## Installation

```
composer require ruvelo/laravel-device
```

That's all for device detection: the package registers itself. Two optional steps for the bot features:

```php
// routes/console.php: refresh the bot operators' IP ranges, for Device::bot()->isVerified()
use Illuminate\Support\Facades\Schedule;

Schedule::command('device:sync-bot-ranges')->weekly();
```

Run `php artisan device:sync-bot-ranges` once now, so verification works before the first scheduled run. Then, if you want AI crawler rules, add the [`device.ai` middleware](#ai-crawler-rules) and publish the config to set them.

## Moving from jenssegers/agent

```diff
- composer require jenssegers/agent
+ composer remove jenssegers/agent && composer require ruvelo/laravel-device
```

```diff
- use Jenssegers\Agent\Agent;
+ use Ruvelo\Device\Agent;

- use Jenssegers\Agent\Facades\Agent;
+ use Ruvelo\Device\Facades\Agent;
```

The package registers the `Agent` alias too, so `Agent::isMobile()` in Blade keeps working without changes. `app('agent')`, `new Agent()` and `new Agent($headers, $userAgent)` behave as before. jenssegers/agent's own test suite runs, unchanged, in [`tests/Unit/JenssegersCompatibilityTest.php`](tests/Unit/JenssegersCompatibilityTest.php).

| jenssegers/agent | Here | Typed API |
|---|---|---|
| `isMobile()` | Same (phones and tablets) | `$device->isMobile()` |
| `isTablet()`, `isPhone()` | Same | `$device->isTablet()`, `isPhone()` |
| `isDesktop()` | Same; false for TVs, consoles and watches | `$device->isDesktop()` |
| `isRobot()`, `robot()` | Same, with AI crawlers | `$device->isBot`, `botName`, `botCategory` |
| `browser()` | Same names ("Chrome", "IE", "Edge"...) plus new ones ("Samsung Internet", "Brave") | `$device->browser->name` |
| `platform()` | Same names ("Windows", "OS X", "AndroidOS", "iOS") | `$device->os->name` ("macOS", "Android", "iPadOS") |
| `version($name)` | Same; full browser version from Client Hints | `$device->browser->version`, `$device->os->version` |
| `device()` | Same (Mobile Detect's names: "iPhone", "Nexus", "Macintosh") | `$device->brand`, `$device->model` |
| `deviceType()` | Same ("desktop", "phone", "tablet", "robot", "other") | `$device->type` |
| `languages()` | Same | `$device->languages` |
| `is('Windows')`, `isIphone()` | Same | `$device->os->is('Windows')` |
| `match($regex)` | Same | |
| `setUserAgent()`, `setHttpHeaders()`, `getUserAgent()` | Same | `Device::fromUserAgent($ua, $headers)` |
| | `toDevice()` | the typed object for this agent |

What changed, on purpose:

- **Browser checks are exact.** `isChrome()` is false on Edge, Opera, Samsung Internet and Brave; `isSafari()` is false on Chrome. `browser()` names Samsung Internet, Yandex, DuckDuckGo and the in-app browsers instead of calling them Chrome or Safari.
- **iPads asking for desktop sites** are tablets when the browser gives it away (Chrome, Firefox and Edge for iPad say so), and with [`@detectIpad`](#ipads).
- **TVs, consoles and watches** are no longer desktops. `deviceType()` calls them "other".
- **Robots** come from this package's own list instead of [jaybizzle/crawler-detect](https://github.com/JayBizzle/Crawler-Detect). It's shorter but current, and sorted into categories; anything calling itself a bot, crawler or spider is still caught. If you depended on an obscure crawler being named, check `robot()` for it.
- **Client Hints** are read when the browser sends them.
- **One Agent per request**, so it's safe under Octane.

## Configuration

Everything works without configuration. To change the defaults:

```
php artisan vendor:publish --tag=device-config
```

| Key | Default | |
|---|---|---|
| `client_hints.read` | `true` (`DEVICE_CLIENT_HINTS`) | Use `Sec-CH-UA-*` headers when the browser sends them |
| `client_hints.request` | platform version, model, full version list, form factors | What the `device.hints` middleware asks for |
| `client_hints.critical` | `[]` | Hints to also send as `Critical-CH`: the browser retries the first request with them |
| `cache.store` | `null` (`DEVICE_CACHE_STORE`) | A cache store to share answers between requests; memory only when null |
| `cache.ttl` | one week | How long cached answers live |
| `ipad_cookie` | `device_ipad` | The cookie `@detectIpad` sets; `null` turns it off |
| `max_length` | `1000` | Longer User-Agents are cut before parsing |
| `blade_directives` | `true` | Register `@mobile` and friends |
| `request_macro` | `true` | Register `$request->device()` and `$request->bot()` |
| `bots.verification.ranges_path` | `null` (`DEVICE_BOT_RANGES_PATH`) | Where `device:sync-bot-ranges` stores the ranges; `storage/app/device-bot-ranges.php` when null |
| `bots.verification.dns` | `false` (`DEVICE_BOT_DNS`) | Also verify by reverse + forward DNS. Lookups block, so they are cached |
| `bots.verification.dns_cache_store` | `null` | Cache store for DNS answers; the default store when null |
| `bots.verification.dns_cache_ttl` | one day | How long DNS answers are cached |
| `bots.verification.timeout` | `15` | Seconds per file when syncing ranges |
| `ai.policies` | everything `allow` | Policy per bot category: `ai-crawler`, `ai-search`, `ai-assistant`, `search`, any other category, and `others` for the rest. `allow`, `block`, `throttle` or `throttle:30` |
| `ai.bots` | `[]` | Policies by bot name, overriding the category: `['GPTBot' => 'block']` |
| `ai.only_verified` | `false` | Block bots that fail verification: `true` for every category, or a list such as `['search', 'ai-crawler']` |
| `ai.throttle` | `60` | Requests a minute for a plain `throttle`, counted per bot |
| `ai.except` | `['robots.txt', 'llms.txt']` | Paths the middleware never blocks |
| `ai.routes` | `false` | Serve `/robots.txt` and `/llms.txt` from these rules |
| `ai.robots.disallow` | `[]` | Paths to disallow for `User-agent: *` in the generated robots.txt |
| `ai.robots.sitemap` | `null` | A sitemap URL (or a list) to add to it |
| `ai.llms.title`, `ai.llms.description`, `ai.llms.sections` | app name, none, a link to the home page | The generated llms.txt |

If you published the config before this release, the new keys still apply with their defaults: Laravel merges the package's config under yours. Publish again (or copy the `bots` and `ai` blocks) to change them.

## Client Hints

Chromium browsers (Chrome, Edge, Opera, Samsung Internet, Brave...) have frozen their User-Agent: every Windows is "Windows NT 10.0", every Mac "10_15_7", every Android phone "Android 10; K", and the browser version ends in ".0.0.0". The real details moved to `Sec-CH-UA-*` request headers.

Three of them arrive on every HTTPS request, and the package uses them as soon as they're there: the brand (so Brave and Opera are recognised), whether the device is mobile, and the platform. For the rest, ask with the `device.hints` middleware:

```php
// bootstrap/app.php
->withMiddleware(function (Middleware $middleware) {
    $middleware->web(append: \Ruvelo\Device\Http\Middleware\RequestClientHints::class);
})
```

or per route with `->middleware('device.hints')`. It sends `Accept-CH`, and browsers include the hints from the next request on: Windows 10 vs 11, the macOS and Android version, the phone model, the full browser version and the form factor. Pass hints to the alias to pick your own: `device.hints:Sec-CH-UA-Model`.

Good to know:

- Browsers only send hints over HTTPS (and to `localhost`).
- The first request of a visit only has the three basic hints. List a hint in `client_hints.critical` to have the browser retry that first request with it; that costs a round trip, once.
- Safari and Firefox don't send Client Hints. For them the User-Agent is still the source, and it hasn't been frozen the same way, except where noted below.
- If a CDN caches pages that differ by device, add the hints you rely on to the `Vary` header.

## iPads

Since iPadOS 13, Safari on an iPad asks for desktop sites with exactly the same User-Agent as Safari on a Mac. No server-side library can tell them apart from the request alone. This package:

- recognises iPads whenever the browser gives it away: Chrome, Firefox, Edge and Opera for iPad keep their iOS names (`CriOS`, `FxiOS`...) in the Mac User-Agent;
- otherwise reports a desktop Mac, with `$device->mightBeIpad` set to `true` for Safari, so you can hedge;
- offers `@detectIpad`, a one-line inline script for your layout's `<head>`. On a "Mac" with a touch screen (Macs have none) it sets a `device_ipad` cookie, and from the next request on the visitor is an iPad running iPadOS, with the version taken from Safari's own version number. The cookie is excluded from Laravel's cookie encryption automatically. The script uses Vite's CSP nonce when you've set one.

The very first page view of an iPad in desktop mode is still a Mac. That's a limit of the web platform, not something a parser can fix.

Two more frozen values: since iOS 26, Safari's User-Agent says iOS 18.6 whatever the real version; the package reads the version from Safari's `Version/26.0` instead. Macs always say 10.15.7 without Client Hints.

## Bots

```php
$device->isBot;          // true
$device->botName;        // "ClaudeBot"
$device->botCategory;    // BotCategory::AiCrawler
$device->isAiBot();      // true for AiCrawler, AiSearch and AiAssistant
```

| Category | Who |
|---|---|
| `Search` | Googlebot, Bingbot, DuckDuckBot, Applebot, YandexBot, Baiduspider, PetalBot... |
| `AiCrawler` | GPTBot, ClaudeBot, MistralAI-Training, CCBot, Bytespider, Google-Extended, Applebot-Extended, Meta-ExternalAgent, Amazonbot, cohere-ai, Diffbot... |
| `AiSearch` | OAI-SearchBot, Claude-SearchBot, PerplexityBot, Amzn-SearchBot, Meta-WebIndexer, MistralAI-Index, YouBot... |
| `AiAssistant` | ChatGPT-User, Claude-User, Perplexity-User, MistralAI-User, DuckAssistBot, Amzn-User, Meta-ExternalFetcher: one page, fetched because a person asked. Also browsers an AI agent drives for a person, which add their own token to a real browser's User-Agent (Claude-Agent, Google-Agent) |
| `Social` | facebookexternalhit, Twitterbot, LinkedInBot, Slackbot, Discordbot, WhatsApp, Mastodon... |
| `Seo`, `Monitoring`, `Feed`, `Archiver` | AhrefsBot, SemrushBot; UptimeRobot, Pingdom, Lighthouse; Feedly; the Internet Archive... |
| `Tool` | curl, Wget, python-requests, Go-http-client, Guzzle, Postman, HeadlessChrome... |
| `Other` | anything else that calls itself a bot, crawler or spider |

A User-Agent is only a claim: anyone can send "Googlebot". If you grant crawlers anything, [verify them](#verifying-bots). Google-Extended and Applebot-Extended are robots.txt names; their owners crawl as Googlebot and Applebot, so expect them only from impostors.

## Verifying bots

```php
use Ruvelo\Device\Device;

$bot = Device::bot();            // the current request; or Device::bot($request), or $request->bot()

$bot->name;                      // "Googlebot"
$bot->isVerified();              // true: the IP is in Google's published ranges
                                 // false: Google publishes ranges and this IP isn't in them
                                 // null: no published method, ranges not synced yet, or not a bot
$bot->isSpoofed();               // true when isVerified() is false
$bot->verification()->toArray(); // ['status' => 'verified', 'method' => 'ip-range', 'matched' => '66.249.64.0/27',
                                 //  'operator' => 'Google', 'sources' => [...], 'reason' => '...', ...]
```

How it works:

- `php artisan device:sync-bot-ranges` downloads the IP range files operators publish and stores them in one PHP file (`storage/app/device-bot-ranges.php`), so a check is an in-memory CIDR match, IPv4 and IPv6. Schedule it weekly. A file that fails to download keeps its previous ranges, and the command exits non-zero so the scheduler can tell you. `--only=Google --only=GPTBot` syncs some sources.
- During a request nothing touches the network, unless you set `bots.verification.dns` to `true`. Then an IP not in the ranges, or an operator verified by DNS only (Yandex), is checked by reverse DNS, a domain check and a forward lookup back to the same IP. Answers are cached for a day.
- `null` is deliberate. Meta, for instance, documents its crawlers' User-Agents but no IP list or hostname, so a Meta crawler can't be verified either way. Before the first sync, everything is `null` too, so nothing gets blocked by accident.
- The IP is `$request->ip()`. Behind a load balancer or CDN, [trust your proxies](https://laravel.com/docs/requests#configuring-trusted-proxies), or every request will look like it comes from them.
- Verification statuses: `Verified`, `Spoofed`, `Unverifiable` (no published method), `Unknown` (method exists but couldn't be applied) and `NotABot`, in the `Ruvelo\Device\Bots\VerificationStatus` enum.

What each operator publishes, and what the package uses (all from the operators' own documentation, checked December 2026):

| Bots | IP ranges | Reverse DNS | Documentation |
|---|---|---|---|
| Googlebot, Google-InspectionTool, GoogleOther, Storebot-Google, Google-CloudVertexBot | [common-crawlers.json](https://developers.google.com/static/crawling/ipranges/common-crawlers.json) | `googlebot.com` | [Verifying Google's crawlers](https://developers.google.com/search/docs/crawling-indexing/verifying-googlebot) |
| AdsBot-Google, Mediapartners-Google | [special-crawlers.json](https://developers.google.com/static/crawling/ipranges/special-crawlers.json) | `google.com` | same |
| FeedFetcher-Google, Google-Read-Aloud, Google-Site-Verification, APIs-Google, Google-GeminiNotebook | [user-triggered-fetchers.json](https://developers.google.com/static/crawling/ipranges/user-triggered-fetchers.json), [user-triggered-fetchers-google.json](https://developers.google.com/static/crawling/ipranges/user-triggered-fetchers-google.json) | `gae.googleusercontent.com`, `google.com` | same |
| Google-Agent | [user-triggered-agents.json](https://developers.google.com/static/crawling/ipranges/user-triggered-agents.json) | | [Google's user-triggered fetchers](https://developers.google.com/search/docs/crawling-indexing/google-user-triggered-fetchers) |
| Bingbot | [bingbot.json](https://www.bing.com/toolbox/bingbot.json) | `search.msn.com` | [How to verify that Bingbot is Bingbot](https://blogs.bing.com/webmaster/2012/08/31/how-to-verify-that-bingbot-is-bingbot) |
| GPTBot, OAI-SearchBot, ChatGPT-User, OAI-AdsBot | [gptbot.json](https://openai.com/gptbot.json), [searchbot.json](https://openai.com/searchbot.json), [chatgpt-user.json](https://openai.com/chatgpt-user.json), [adsbot.json](https://openai.com/adsbot.json) | | [OpenAI's crawlers](https://developers.openai.com/api/docs/bots) |
| ClaudeBot, Claude-User, Claude-SearchBot | [bots.json](https://claude.com/crawling/bots.json) | | [Anthropic's crawlers](https://support.claude.com/en/articles/8896518) |
| Claude-Agent | [sail](https://claude.com/.well-known/sail) (its `Claude-Agent` service) | | [Anthropic's hosted browsers](https://support.claude.com/en/articles/18234133) |
| Applebot | [applebot.json](https://search.developer.apple.com/applebot.json) | `applebot.apple.com` | [About Applebot](https://support.apple.com/en-us/119829) |
| PerplexityBot, Perplexity-User | [perplexitybot.json](https://www.perplexity.ai/perplexitybot.json), [perplexity-user.json](https://www.perplexity.ai/perplexity-user.json) | | [Perplexity crawlers](https://docs.perplexity.ai/guides/bots) |
| DuckDuckBot, DuckAssistBot | [duckduckbot.json](https://duckduckgo.com/duckduckbot.json), [duckassistbot.json](https://duckduckgo.com/duckassistbot.json) | | [DuckDuckBot](https://duckduckgo.com/duckduckgo-help-pages/results/duckduckbot), [DuckAssistBot](https://duckduckgo.com/duckduckgo-help-pages/results/duckassistbot) |
| CCBot | [ccbot.json](https://index.commoncrawl.org/ccbot.json) | `crawl.commoncrawl.org` | [CCBot](https://commoncrawl.org/ccbot) |
| Amazonbot, Amzn-SearchBot, Amzn-User | lists on [ip-addresses](https://developer.amazon.com/amazonbot/ip-addresses/), [searchbot-ip-addresses](https://developer.amazon.com/amazonbot/searchbot-ip-addresses/), [live-ip-addresses](https://developer.amazon.com/amazonbot/live-ip-addresses/) | | [Amazonbot](https://developer.amazon.com/amazonbot) |
| MistralAI-User, MistralAI-Index | [mistralai-user-ips.json](https://mistral.ai/mistralai-user-ips.json), [mistralai-index-ips.json](https://mistral.ai/mistralai-index-ips.json) | | [Mistral AI robots](https://docs.mistral.ai/robots) |
| YandexBot | | `yandex.ru`, `yandex.net`, `yandex.com` | [Checking Yandex robots](https://yandex.com/support/webmaster/robot-workings/check-yandex-robots.html) |

Not verifiable (`null`), because the operator publishes no method: Meta's crawlers (Meta-ExternalAgent, Meta-ExternalFetcher, Meta-WebIndexer, facebookexternalhit), MistralAI-Training, Anthropic's retired Claude-Web and anthropic-ai, and every bot not in the table. The list lives in [`src/Bots/Operators.php`](src/Bots/Operators.php); a pull request with the operator's documentation link is all it takes to add one.

## AI crawler rules

One config decides what each kind of bot may do, and both the middleware and the generated `robots.txt` follow it:

```php
// config/device.php
'ai' => [
    'policies' => [
        'ai-crawler' => 'block',        // training crawlers: GPTBot, ClaudeBot, CCBot, Bytespider...
        'ai-search' => 'allow',         // AI search indexers: OAI-SearchBot, PerplexityBot...
        'ai-assistant' => 'throttle:30', // fetches a person asked for: ChatGPT-User, Claude-User...
        'search' => 'allow',            // Googlebot, Bingbot...
        'others' => 'allow',            // every other category (link previews, SEO tools, curl...)
    ],
    'bots' => ['Amazonbot' => 'allow'], // by name, overriding the category
    'only_verified' => ['search', 'ai-crawler', 'ai-search'], // impostors get a 403
    // ...
],
```

```php
// bootstrap/app.php: every web route
->withMiddleware(function (Middleware $middleware) {
    $middleware->web(append: \Ruvelo\Device\Http\Middleware\ApplyAiRules::class);
})

// or per route
Route::middleware('device.ai')->group(...);
```

- `block` answers 403, `throttle` answers 429 with `Retry-After` past the limit (requests a minute, counted per bot, with Laravel's rate limiter). Visitors that aren't bots are never touched.
- `only_verified` uses [bot verification](#verifying-bots): a bot whose operator publishes ranges and whose IP isn't in them is blocked. Bots that can't be verified (`null`) pass, so sync the ranges first.
- With the defaults every bot is allowed, so adding the middleware changes nothing until you configure it.
- `robots.txt` and `llms.txt` are never blocked (`ai.except`), so blocked crawlers can read why.
- Google-Extended and Applebot-Extended never send requests of their own (Google and Apple train on what Googlebot and Applebot fetch), so the middleware can't block them without blocking search. Say it in `robots.txt`, which is what they read.

### robots.txt and llms.txt

```
php artisan device:robots                 # print the robots.txt rules
php artisan device:robots --write         # write public/robots.txt (--force to overwrite)
php artisan device:robots --llms          # print an llms.txt stub
php artisan device:robots --llms --write  # write public/llms.txt
```

With the config above it prints:

```
# Generated by ruvelo/laravel-device from config/device.php (device.ai).

# AI crawler (ai-crawler)
User-agent: GPTBot
User-agent: MistralAI-Training
User-agent: ClaudeBot
...
User-agent: Google-Extended
User-agent: Applebot-Extended
User-agent: CCBot
...
Disallow: /

User-agent: *
Disallow:
```

Bots are named by the robots.txt token their operator documents, which isn't always their User-Agent name: `Google-Extended`, `Applebot-Extended`, `bingbot`, `Yandex`, `AdsBot-Google` (which ignores `User-agent: *`), `facebookexternalhit`. Only `block` can be said in robots.txt; throttling and verification are the middleware's job. Fetchers acting for a person that their operators say ignore robots.txt (Google's user-triggered fetchers, Claude-Agent) are left out. Add your own paths with `ai.robots.disallow` and your sitemap with `ai.robots.sitemap`.

Set `ai.routes` to `true` to serve both files from the config instead, always in sync with it. Delete `public/robots.txt` then: the web server answers before Laravel does. The llms.txt stub ([llmstxt.org](https://llmstxt.org)) takes its title, summary and links from `ai.llms`.

## Blade

```blade
@mobile
    <a href="/app">Get the app</a>
@elsebot
    {{-- crawlers get the plain page --}}
@else
    <a href="/download">Download for desktop</a>
@endmobile

@device('tv', 'console') <p>Use your remote: arrows and OK.</p> @enddevice
```

`@mobile` means phones and tablets, as in jenssegers/agent; use `@phone` for phones only. Every directive has `@else…`, `@unless…` and `@end…` forms. To use `$device` in every view, add the `device.share` middleware (`device.share:visitor` names the variable `$visitor`).

## For developers

### PHP API

```php
use Ruvelo\Device\Device;
use Ruvelo\Device\DeviceType;

$device = $request->device();                      // the request macro
$device = Device::fromRequest();                   // the current request
$device = Device::fromUserAgent($ua);              // any string, e.g. from your logs
$device = Device::fromUserAgent($ua, $headers);    // with Sec-CH-UA-*, Accept-Language... in any common shape

$device->is('mobile');                             // phones and tablets
$device->is(DeviceType::Tv, 'console');            // any of these
$device->browser->is('firefox');                   // case-insensitive name check
$device->browser->major();                         // 143
(string) $device->os;                              // "Windows 11"
$device->language();                               // "fr-be"
$device->toArray();                                // see below

$bot = Device::bot();                              // or $request->bot(): the bot, with verification
$bot->isVerified();                                // true, false or null
```

| Property | Type | |
|---|---|---|
| `type` | `DeviceType` | `Desktop`, `Phone`, `Tablet`, `Tv`, `Console`, `Wearable`, `Bot`, `Unknown` |
| `browser`, `os`, `engine` | `Browser`, `OperatingSystem`, `Engine` | Each with `name` and `version` (strings or null), `major()`, `atLeast()`, `is()`, `known()` |
| `brand`, `model` | `?string` | "Apple"/"iPhone", "Samsung"/"SM-S938B", "Sony"/"PlayStation 5" |
| `isBot`, `botName`, `botCategory` | `bool`, `?string`, `?BotCategory` | |
| `languages` | `list<string>` | From Accept-Language, most preferred first, lowercased |
| `usedClientHints` | `bool` | Whether Client Hints changed the answer |
| `mightBeIpad` | `bool` | Safari on a Mac, which might be an iPad in desktop mode |
| `userAgent` | `string` | What was parsed |

### JSON

`Device` is `JsonSerializable`, so `return $request->device();` or `response()->json($device)` gives React, Vue and Inertia apps the same answer:

```json
{
    "type": "phone",
    "browser": { "name": "Samsung Internet", "version": "28.0" },
    "os": { "name": "Android", "version": "15" },
    "engine": { "name": "Blink", "version": "130.0.0.0" },
    "brand": "Samsung",
    "model": "SM-S938B",
    "is_bot": false,
    "bot": null,
    "languages": ["en-gb"],
    "used_client_hints": false,
    "might_be_ipad": false,
    "user_agent": "Mozilla/5.0 (Linux; Android 15; SM-S938B) ..."
}
```

For bots, `bot` is `{"name": "GPTBot", "category": "ai-crawler"}`. `Device::fromArray()` reads it back.

### Middleware

| Alias | Class | Does |
|---|---|---|
| `device.share` | `Http\Middleware\ShareDevice` | Shares `$device` (or the name you pass) with every view |
| `device.hints` | `Http\Middleware\RequestClientHints` | Sends `Accept-CH` (and `Critical-CH`) to ask for Client Hints |
| `device.ai` | `Http\Middleware\ApplyAiRules` | Allows, blocks or throttles bots by the `ai` config |

### Commands

| Command | Does |
|---|---|
| `device:sync-bot-ranges` | Downloads the operators' IP ranges for bot verification. `--only=` picks sources, operators or bots. Schedule it weekly |
| `device:robots` | Prints robots.txt rules from the `ai` config; `--llms` for the llms.txt stub, `--write` (and `--force`, `--path=`) to write the file |

### Events and exceptions

Detection changes nothing, so there are no events. Exceptions implement `Ruvelo\Device\Exceptions\DeviceException`: `InvalidDeviceType` (an unknown name passed to `is()` or `@device`) and `UnknownMethod` (a magic method on `Agent` that doesn't start with "is"; still a `BadMethodCallException`, as before).

### In your tests

`Ruvelo\Device\Testing\UserAgents` holds real, current User-Agents, so you don't have to collect them:

```php
use Ruvelo\Device\Testing\UserAgents;

$this->withHeader('User-Agent', UserAgents::IPHONE)->get('/')->assertSee('Get the app');
$this->withHeader('User-Agent', UserAgents::GPTBOT)->get('/articles/1')->assertForbidden();
```

For bot verification, swap the DNS resolver so no test touches the network, and fake the operators' files with `Http::fake()` before running `device:sync-bot-ranges`:

```php
use Ruvelo\Device\Bots\DnsResolver;
use Ruvelo\Device\Testing\FakeDns;

$this->app->instance(DnsResolver::class, new FakeDns(
    reverse: ['66.249.66.1' => 'crawl-66-249-66-1.googlebot.com'],
    forward: ['crawl-66-249-66-1.googlebot.com' => ['66.249.66.1']],
));
```

### Integrations

- **Proxies and CDNs**: verification and per-bot throttling read `$request->ip()`. Configure [trusted proxies](https://laravel.com/docs/requests#configuring-trusted-proxies) (Cloudflare, a load balancer) so it's the visitor's address.
- **Scheduler**: `Schedule::command('device:sync-bot-ranges')->weekly()`, as in [Installation](#installation). Each server reads its own ranges file, so don't add `onOneServer()` unless `bots.verification.ranges_path` points at storage they share. Run it in your deploy script too, so a fresh server starts with ranges.
- **Octane and queues**: the ranges file is re-read within a minute of a sync; nothing else is kept between requests.
- **Route caching**: the optional `/robots.txt` and `/llms.txt` routes use a controller, so `route:cache` keeps them.
- **Cache**: throttling uses Laravel's rate limiter (the default cache store); DNS answers use `bots.verification.dns_cache_store`.

### How detection works

The package keeps its own rule tables, in [`src/Detection`](src/Detection), ordered from most to least specific: bots, browsers, operating systems, then TVs, consoles, wearables and Android makers. Client Hints override the User-Agent where they're more reliable. [Mobile Detect](https://github.com/serbanghita/Mobile-Detect) (MIT, maintained) answers only what those tables don't recognise, the long tail of phones and tablets, and provides the device names behind `Agent::device()` and the magic `isNexus()`-style methods. It has no dependencies of its own beyond PSR-16, which Laravel already ships.

Each answer is kept in memory for the life of the process, up to 500 User-Agents, so long-running workers don't grow. Set `cache.store` to share answers between processes; entries are keyed by the rules' version, so an update never serves stale answers.

Found a User-Agent it gets wrong? [Open an issue](https://github.com/Ruvelo/laravel-device/issues) with the string (and the `Sec-CH-UA-*` headers, if any), or add it to [`tests/Fixtures/user-agents.php`](tests/Fixtures/user-agents.php) in a pull request.

### Laravel Boost

If your app uses [Laravel Boost](https://laravel.com/docs/boost), `php artisan boost:install` picks up this package's guidelines, so your coding agent uses `$request->device()` instead of hand-written User-Agent regexes, branches on bot categories rather than names, and uses the test User-Agents.

## Upgrading

### From 1.0

Nothing to do: every addition is opt-in, and nothing existing changed.

- The bot verification and AI crawler rules are new. The `bots` and `ai` config keys apply with their defaults (everything allowed, DNS off) even if you published the config before; [publish it again](#configuration) or copy those two blocks to change them.
- New: `Device::bot()`, the `$request->bot()` macro (off with `request_macro`, like `device()`; if your app already defines a `bot` request macro, yours is kept), the `device.ai` middleware alias and two commands.
- To use verification, run `php artisan device:sync-bot-ranges` and [schedule it](#installation). It writes `storage/app/device-bot-ranges.php`; nothing has to be migrated.

## Contributing

Pull requests are welcome, and new User-Agents most of all. Clone, `composer install`, then `composer check` runs code style (Pint), static analysis (PHPStan level 8) and the tests, exactly as CI does. See [CONTRIBUTING.md](CONTRIBUTING.md) and the [changelog](CHANGELOG.md).

The demo and screenshots are built from the package itself: `composer demo` writes the static demo into `build/`, and `demo/screenshots.sh` regenerates `art/`.

## Credits

Built by [François Bultez](https://github.com/francoisbultez) at [Valtry](https://valtry.co.uk/?utm_source=ruvelo&utm_medium=github&utm_campaign=laravel-device), the website security scanner, and everyone who [contributes](https://github.com/Ruvelo/laravel-device/graphs/contributors).

Thanks to [Jens Segers](https://github.com/jenssegers) for [jenssegers/agent](https://github.com/jenssegers/agent), which served the Laravel community for a decade and whose API the `Agent` class keeps, and to [Şerban Ghiţă](https://github.com/serbanghita) and the contributors of [Mobile Detect](https://github.com/serbanghita/Mobile-Detect).

## License

MIT. See [LICENSE](LICENSE).
