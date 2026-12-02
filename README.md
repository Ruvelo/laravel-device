<p align="center">
  <a href="https://ruvelo.github.io/laravel-device/"><img src="art/banner.png" alt="Laravel Device: know who's on the other end" width="100%"></a>
</p>

<p align="center">
  <a href="https://ruvelo.github.io/laravel-device/"><strong>Live demo</strong></a> &nbsp;&nbsp;&nbsp;
  <a href="#configuration"><strong>Configuration</strong></a> &nbsp;&nbsp;&nbsp;
  <a href="#insights-whats-visiting"><strong>Insights</strong></a> &nbsp;&nbsp;&nbsp;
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

**Know who's on the other end.** Phones, tablets, TVs, consoles and watches; browsers, operating systems and engines; search engines, link previews and AI crawlers. It reads User-Agent Client Hints, so Windows 11, Brave and real Android models show up as they are. Optionally, it counts what visits your site each day (people, search engines, AI crawlers) without storing anything personal, and keeps its bot list current between releases.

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
- **User-Agent Client Hints**: `Sec-CH-UA`, `-Mobile`, `-Platform`, `-Platform-Version`, `-Model`, `-Full-Version-List`, `-Form-Factors`, `-Arch` and `-Bitness`, used when present, plus a middleware (or one config switch) that asks browsers for them.
- **Insights: what's visiting** (opt-in): daily counts of humans and each kind of bot, in your cache or one small table, with `php artisan device:report`, a [Laravel Pulse](https://pulse.laravel.com) card and a [Filament](https://filamentphp.com) widget. No IP addresses, User-Agents or URLs are kept.
- **Bot list updates between releases**: `php artisan device:update` downloads the latest list from this repository, checks its SHA-256 checksum and contents, and uses it only while it's newer than the one built in. Never runs unless you run or schedule it.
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

Optional, only for the [Insights dashboards](#integrations-pulse-and-filament): Laravel Pulse 1.4+ and Filament 4.14+ or 5 (`filament/widgets`). Neither is required; the classes that use them are only loaded when you do.

## Installation

```
composer require ruvelo/laravel-device
```

That's all detection needs. Two optional extras:

```php
// routes/console.php: keep the bot list current between releases (it never runs on its own)
use Illuminate\Support\Facades\Schedule;

Schedule::command('device:update')->daily();
```

```
# .env: count what visits your site (see Insights below)
DEVICE_INSIGHTS=true
```

With `DEVICE_INSIGHTS_DRIVER=database`, publish and run the migration for its table: `php artisan vendor:publish --tag=device-migrations && php artisan migrate`.

### Upgrading from 1.0

Nothing to do: every new feature is off until you turn it on, and the API, config keys and JSON shape of 1.0 are unchanged. Worth knowing:

- **If you published `config/device.php`**, the new keys (`client_hints.send`, `insights`, `bot_list`) take their defaults from the package, so there's no need to republish. Republish (`--force`) only if you want them in your file, commented.
- **`Device` gains `architecture` and `bitness`** (from `Sec-CH-UA-Arch` and `-Bitness`). They're `null` unless the browser sent those hints, and `toArray()` / JSON only include them when they're set.
- **`Sec-CH-UA` GREASE brands with leading punctuation**, like MDN's `"(Not(A:Brand"`, are now ignored. A Chromium build that sends only that and `"Chromium"` used to come out as a browser named "(Not(A:Brand"; it's now "Chromium".
- **The bot list now lives in one format** shared with downloads. `Bots::rules()` returns the list in use; the built-in one is `Bots::builtInRules()`.
- **Cached answers** (with `cache.store` set) are keyed by the bot list's version too, so they're recomputed once after the upgrade, and again whenever `device:update` stores a newer list.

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
| `client_hints.send` | `false` (`DEVICE_CLIENT_HINTS_SEND`) | Append the `device.hints` middleware to the `web` group, so every page asks for the hints in `request` |
| `client_hints.request` | platform version, model, full version list, form factors | What the `device.hints` middleware asks for. Add `Sec-CH-UA-Arch` and `Sec-CH-UA-Bitness` for `$device->architecture` and `bitness` |
| `client_hints.critical` | `[]` | Hints to also send as `Critical-CH`: the browser retries the first request with them |
| `insights.enabled` | `false` (`DEVICE_INSIGHTS`) | Count visits per day by category. See [Insights](#insights-whats-visiting) |
| `insights.middleware_groups` | `['web']` | Groups the `device.insights` middleware is appended to when enabled; `[]` to add it to routes yourself |
| `insights.driver` | `cache` (`DEVICE_INSIGHTS_DRIVER`) | `cache` (one counter per day and bucket) or `database` (one small table; publish the migration) |
| `insights.cache_store` | `null` (`DEVICE_INSIGHTS_CACHE_STORE`) | Cache store for the counters; the default store when null |
| `insights.connection` | `null` (`DEVICE_INSIGHTS_DB_CONNECTION`) | Database connection for the `database` driver; the default when null |
| `insights.table` | `device_insights` | Table for the `database` driver |
| `insights.sample_rate` | `1.0` (`DEVICE_INSIGHTS_SAMPLE_RATE`) | Share of requests counted. At `0.1`, one request in ten is counted, ten times over |
| `insights.keep_days` | `90` | Counters older than this expire (cache) or are deleted now and then (database) |
| `bot_list.path` | `storage/app/device/bots.json` (`DEVICE_BOT_LIST_PATH`) | Where `device:update` stores the downloaded list; `null` ignores downloaded lists |
| `bot_list.url` | this repository's `resources/bots.json` on `main` (`DEVICE_BOT_LIST_URL`) | Where `device:update` downloads from (https only; the checksum is read from the same URL plus `.sha256`) |
| `bot_list.timeout` | `10` | Seconds before a download gives up |
| `cache.store` | `null` (`DEVICE_CACHE_STORE`) | A cache store to share answers between requests; memory only when null |
| `cache.ttl` | one week | How long cached answers live |
| `ipad_cookie` | `device_ipad` | The cookie `@detectIpad` sets; `null` turns it off |
| `max_length` | `1000` | Longer User-Agents are cut before parsing |
| `blade_directives` | `true` | Register `@mobile` and friends |
| `request_macro` | `true` | Register `$request->device()` |

## Client Hints

Chromium browsers (Chrome, Edge, Opera, Samsung Internet, Brave...) have frozen their User-Agent: every Windows is "Windows NT 10.0", every Mac "10_15_7", every Android phone "Android 10; K", and the browser version ends in ".0.0.0". The real details moved to `Sec-CH-UA-*` request headers.

Three of them arrive on every HTTPS request, and the package uses them as soon as they're there: the brand (so Brave and Opera are recognised), whether the device is mobile, and the platform. For the rest, ask with the `device.hints` middleware:

```php
// bootstrap/app.php
->withMiddleware(function (Middleware $middleware) {
    $middleware->web(append: \Ruvelo\Device\Http\Middleware\RequestClientHints::class);
})
```

or per route with `->middleware('device.hints')`, or set `DEVICE_CLIENT_HINTS_SEND=true` to have the package append it to the `web` group for you. It's off by default. It sends `Accept-CH`, and browsers include the hints from the next request on: Windows 10 vs 11, the macOS and Android version, the phone model, the full browser version and the form factor. Pass hints to the alias to pick your own: `device.hints:Sec-CH-UA-Model`.

For a response built outside the middleware stack, add the headers yourself:

```php
use Ruvelo\Device\Http\Middleware\RequestClientHints;

return RequestClientHints::apply(response()->view('home'), ['Sec-CH-UA-Model', 'Sec-CH-UA-Platform-Version']);
```

What each hint changes:

| Hint | Sent | Gives you |
|---|---|---|
| `Sec-CH-UA` | always | The real brand (Brave, Opera, Edge) and major version |
| `Sec-CH-UA-Mobile`, `-Platform` | always | Phone or tablet on Android; the operating system |
| `Sec-CH-UA-Platform-Version` | when asked | Windows 11 (`13.0.0` and above) vs 10 (`1.0.0` to `10.0.0`), as [Microsoft documents](https://learn.microsoft.com/en-us/microsoft-edge/web-platform/how-to-detect-win11); the real macOS and Android versions |
| `Sec-CH-UA-Model` | when asked | The Android model ("Pixel 3 XL") and maker, instead of the reduced "K" |
| `Sec-CH-UA-Full-Version-List` | when asked | The full browser version ("141.0.7390.66") instead of "141.0.0.0" |
| `Sec-CH-UA-Form-Factors` | when asked | Tablet, phone or watch |
| `Sec-CH-UA-Arch`, `-Bitness` | when asked | `$device->architecture` ("x86", "arm") and `$device->bitness` ("64") |

`$device->usedClientHints` tells you whether hints changed the answer.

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

A User-Agent is only a claim: anyone can send "Googlebot". If you grant crawlers anything, verify them by reverse DNS or the operator's published IP ranges. Google-Extended and Applebot-Extended are robots.txt names; their owners crawl as Googlebot and Applebot, so expect them only from impostors.

### Keeping the bot list current

New AI crawlers appear every month. Between package releases, `php artisan device:update` fetches the list published in this repository ([`resources/bots.json`](resources/bots.json)) and stores it in `storage/app/device/bots.json`:

```
php artisan device:update            # download, check and store, if newer
php artisan device:update --status   # which list is in use
php artisan device:update --reset    # delete the download, back to the built-in list
```

Before anything is stored, the download must match its published SHA-256 checksum (`bots.json.sha256`), be in a format this version reads, have only patterns that compile, and still file Googlebot, GPTBot and ChatGPT-User correctly while leaving Chrome, Safari and Samsung Internet alone. Anything wrong leaves the current list in place and the command exits non-zero. A stored list is used only while it's newer than the one built into the package, so `composer update` always wins, and a missing or damaged file falls back to the built-in list silently.

It never runs by itself: [schedule it](#installation) if you want it. Under Octane or a queue worker, restart the workers after an update; they read the list once.

## Insights: what's visiting

How much of your traffic is people, and how much is search engines, AI crawlers or HTTP scripts? Turn on Insights and the package counts every web request into a daily bucket:

```
DEVICE_INSIGHTS=true
```

| Bucket | Counts |
|---|---|
| `human` | Browsers that aren't bots |
| `bot:search`, `bot:ai-crawler`, `bot:ai-search`, `bot:ai-assistant`, `bot:social`, `bot:seo`, `bot:monitoring`, `bot:feed`, `bot:archiver`, `bot:tool` | Each [bot category](#bots) |
| `bot:other` | Unlisted bots: anything else that says it's a bot, crawler or spider |
| `unknown` | No User-Agent, or one nothing can be made of |

**Cheap, and nothing personal.** Each request adds one to a counter, after the response is sent where the server allows it. The default driver uses your cache (one key per day and bucket, expiring after `keep_days`); `database` keeps one row per day and bucket in a small table. Only the date, the bucket name and the number are stored: no IP addresses, User-Agents, URLs or cookies. On busy sites, set `DEVICE_INSIGHTS_SAMPLE_RATE=0.1` to count one request in ten, ten times over. If the store fails, the request carries on and the error is reported once.

**Read them** from the command line:

```
php artisan device:report             # the last 7 days
php artisan device:report --days=30
php artisan device:report --json
```

```
+------------+--------+---------------+------------+-----+
| Day        | Humans | Search engine | AI crawler | All |
+------------+--------+---------------+------------+-----+
| 2026-12-02 | 40     | 3             | 0          | 43  |
| 2026-12-03 | 50     | 2             | 10         | 62  |
| Total      | 90     | 5             | 10         | 105 |
+------------+--------+---------------+------------+-----+
  Humans 86%, bots 14% (AI 10%).
```

or in code:

```php
use Ruvelo\Device\Insights\Insights;

$report = app(Insights::class)->report(days: 7);

$report->humans();            // 90
$report->aiBots();            // 10
$report->totals();            // ['human' => 90, 'bot:search' => 5, 'bot:ai-crawler' => 10]
$report->series('ai');        // [0, 10]: per day, oldest first ('humans', 'bots', 'ai' or a bucket)
```

**Verified and unverified bots.** Give Insights a check (reverse DNS, published IP ranges...) and bots are split into `bot:search:verified` and `bot:search:unverified`, and so on. Return `null` when a bot can't be checked:

```php
// AppServiceProvider::boot(): Googlebot by reverse DNS, as Google documents; other bots unchecked
use Illuminate\Http\Request;
use Ruvelo\Device\Device;
use Ruvelo\Device\Insights\Insights;

app(Insights::class)->verifyBotsUsing(function (Device $device, ?Request $request): ?bool {
    if ($device->botName !== 'Googlebot' || $request?->ip() === null) {
        return null;
    }

    $host = gethostbyaddr($request->ip()) ?: '';

    return preg_match('/\.(googlebot|google)\.com$/', $host) === 1
        && in_array($request->ip(), gethostbynamel($host) ?: [], true);
});
```

The check runs after the response is sent, but a DNS lookup per bot request still costs; cache its answers per IP for real use. Only the result is counted; the IP address is never stored.

To count only some routes, set `insights.middleware_groups` to `[]` and add the `device.insights` middleware where you want it.

## Integrations: Pulse and Filament

Both read the same counters as `device:report`, and both are optional: the package doesn't require Pulse or Filament, and their classes are only loaded when you use them.

**[Laravel Pulse](https://pulse.laravel.com)** (1.4+). With Pulse installed, the card is registered as a Livewire component. Add it to your published dashboard (`resources/views/vendor/pulse/dashboard.blade.php`):

```blade
<livewire:device.insights cols="4" />
```

It shows humans, bots and AI bots, then every bucket with its share, over the dashboard's period rounded up to whole days.

**[Filament](https://filamentphp.com)** (4.14+ or 5). Add the widget to a panel or a page:

```php
use Ruvelo\Device\Integrations\Filament\InsightsWidget;

$panel->widgets([InsightsWidget::class]);
```

It shows humans, bots, AI bots and search engines over the last 7 days, each with a daily sparkline. Extend it and set `protected int $days = 30;` for another range.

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
```

| Property | Type | |
|---|---|---|
| `type` | `DeviceType` | `Desktop`, `Phone`, `Tablet`, `Tv`, `Console`, `Wearable`, `Bot`, `Unknown` |
| `browser`, `os`, `engine` | `Browser`, `OperatingSystem`, `Engine` | Each with `name` and `version` (strings or null), `major()`, `atLeast()`, `is()`, `known()` |
| `brand`, `model` | `?string` | "Apple"/"iPhone", "Samsung"/"SM-S938B", "Sony"/"PlayStation 5" |
| `isBot`, `botName`, `botCategory` | `bool`, `?string`, `?BotCategory` | |
| `languages` | `list<string>` | From Accept-Language, most preferred first, lowercased |
| `usedClientHints` | `bool` | Whether Client Hints changed the answer |
| `architecture`, `bitness` | `?string` | "x86"/"arm" and "64"/"32", from `Sec-CH-UA-Arch` and `-Bitness` only; null otherwise |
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

For bots, `bot` is `{"name": "GPTBot", "category": "ai-crawler"}`. When the browser sent `Sec-CH-UA-Arch` or `-Bitness`, `architecture` and `bitness` are added after `user_agent`. `Device::fromArray()` reads it all back.

### Middleware

| Alias | Class | Does |
|---|---|---|
| `device.share` | `Http\Middleware\ShareDevice` | Shares `$device` (or the name you pass) with every view |
| `device.hints` | `Http\Middleware\RequestClientHints` | Sends `Accept-CH` (and `Critical-CH`) to ask for Client Hints. Added to `web` by `client_hints.send` |
| `device.insights` | `Http\Middleware\CountVisits` | Counts the request for [Insights](#insights-whats-visiting) when `insights.enabled` is on. Added to `insights.middleware_groups` automatically |

### Commands

| Command | Does |
|---|---|
| `device:report {--days=7} {--json}` | Prints the Insights counters, one row per day |
| `device:update {--url=} {--force} {--status} {--reset}` | Downloads, checks and stores the latest bot list |

### Events and exceptions

Detection changes nothing, so there are no events. Exceptions implement `Ruvelo\Device\Exceptions\DeviceException`: `InvalidDeviceType` (an unknown name passed to `is()` or `@device`), `UnknownMethod` (a magic method on `Agent` that doesn't start with "is"; still a `BadMethodCallException`, as before) and `InvalidBotList` (a bot list that fails its checks; `device:update` catches it and reports it).

### In your tests

`Ruvelo\Device\Testing\UserAgents` holds real, current User-Agents, so you don't have to collect them:

```php
use Ruvelo\Device\Testing\UserAgents;

$this->withHeader('User-Agent', UserAgents::IPHONE)->get('/')->assertSee('Get the app');
$this->withHeader('User-Agent', UserAgents::GPTBOT)->get('/articles/1')->assertForbidden();
```

### How detection works

The package keeps its own rule tables, in [`src/Detection`](src/Detection), ordered from most to least specific: bots, browsers, operating systems, then TVs, consoles, wearables and Android makers. Client Hints override the User-Agent where they're more reliable. [Mobile Detect](https://github.com/serbanghita/Mobile-Detect) (MIT, maintained) answers only what those tables don't recognise, the long tail of phones and tablets, and provides the device names behind `Agent::device()` and the magic `isNexus()`-style methods. It has no dependencies of its own beyond PSR-16, which Laravel already ships.

The bot rules are a versioned list ([`Detection/BotList`](src/Detection/BotList.php)) in one format for the built-in list and the downloaded one: `{"schema": 1, "version": "2026.12.03", "rules": [{"pattern": ..., "name": ..., "category": ...}]}`. The built-in list is written in PHP and exported to [`resources/bots.json`](resources/bots.json) by `composer bots`; a test fails if the two drift apart.

Each answer is kept in memory for the life of the process, up to 500 User-Agents, so long-running workers don't grow. Set `cache.store` to share answers between processes; entries are keyed by the rules' version and the bot list's version, so an update never serves stale answers.

Found a User-Agent it gets wrong? [Open an issue](https://github.com/Ruvelo/laravel-device/issues) with the string (and the `Sec-CH-UA-*` headers, if any), or add it to [`tests/Fixtures/user-agents.php`](tests/Fixtures/user-agents.php) in a pull request.

### Laravel Boost

If your app uses [Laravel Boost](https://laravel.com/docs/boost), `php artisan boost:install` picks up this package's guidelines, so your coding agent uses `$request->device()` instead of hand-written User-Agent regexes, branches on bot categories rather than names, and uses the test User-Agents.

## Contributing

Pull requests are welcome, and new User-Agents most of all. Clone, `composer install`, then `composer check` runs code style (Pint), static analysis (PHPStan level 8) and the tests, exactly as CI does. After changing the bot rules, bump `BotList::BUILT_IN_VERSION` and run `composer bots` to export them to `resources/bots.json`, which is what `device:update` downloads once merged. See [CONTRIBUTING.md](CONTRIBUTING.md) and the [changelog](CHANGELOG.md).

The demo and screenshots are built from the package itself: `composer demo` writes the static demo into `build/`, and `demo/screenshots.sh` regenerates `art/`.

## Credits

Built by [François Bultez](https://github.com/francoisbultez) at [Valtry](https://valtry.co.uk/?utm_source=ruvelo&utm_medium=github&utm_campaign=laravel-device), the website security scanner, and everyone who [contributes](https://github.com/Ruvelo/laravel-device/graphs/contributors).

Thanks to [Jens Segers](https://github.com/jenssegers) for [jenssegers/agent](https://github.com/jenssegers/agent), which served the Laravel community for a decade and whose API the `Agent` class keeps, and to [Şerban Ghiţă](https://github.com/serbanghita) and the contributors of [Mobile Detect](https://github.com/serbanghita/Mobile-Detect).

## License

MIT. See [LICENSE](LICENSE).
