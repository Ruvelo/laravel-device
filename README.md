<p align="center">
  <a href="https://ruvelo.github.io/laravel-device/"><img src="art/banner.png" alt="Laravel Device: know who's on the other end" width="100%"></a>
</p>

<p align="center">
  <a href="https://ruvelo.github.io/laravel-device/"><strong>Live demo</strong></a> &nbsp;&nbsp;&nbsp;
  <a href="#configuration"><strong>Configuration</strong></a> &nbsp;&nbsp;&nbsp;
  <a href="#verifying-bots"><strong>Bot verification</strong></a> &nbsp;&nbsp;&nbsp;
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

Tells you what's on the other end of a request: the device, browser, operating system, and whether it's a bot.

Built to [the Ruvelo Five](https://ruvelo.github.io/#five): compact, correct, clear, complete, customisable.

## Quick start

```
composer require ruvelo/laravel-device
```

Then ask:

```php
$device = $request->device();

$device->type;            // DeviceType::Phone
$device->browser->name;   // "Samsung Internet"
$device->isBot;           // false
```

That's it. There's nothing to publish, migrate or configure. In Blade, `@mobile … @endmobile` works straight away too.

Coming from jenssegers/agent? Change the import from `Jenssegers\Agent` to `Ruvelo\Device`; see [Moving from jenssegers/agent](#moving-from-jenssegersagent).

## What you get

- The device type: desktop, phone, tablet, TV, games console, watch or bot.
- The browser, operating system and engine, with versions.
- The maker and model, when the browser gives them away.
- Bots, sorted by what they're for: search engines, AI crawlers, link previews, SEO tools and more.
- Blade directives: `@mobile`, `@phone`, `@tablet`, `@desktop`, `@bot`.
- A drop-in `Agent` class with the same methods and answers as jenssegers/agent.
- Fast (about 70 µs to parse a new User-Agent on a Raspberry Pi 5) and small (one dependency).

Try it on 34 real visitors in the [live demo](https://ruvelo.github.io/laravel-device/).

## Optional features

All of these are off by default. Nothing changes until you switch one on.

### Bot verification

Checks that "Googlebot" really is Google, against the IP ranges each operator publishes. Off until you sync the ranges: run `php artisan device:sync-bot-ranges` once and schedule it weekly, then call `Device::bot()->isVerified()`. [Details](#verifying-bots).

### AI crawler rules and robots.txt

Allow, block or throttle AI crawlers and other bots by category. Off by default (every bot is allowed): set the rules under `ai` in `config/device.php` and add the `device.ai` middleware. `php artisan device:robots` writes the matching `robots.txt`. [Details](#ai-crawler-rules).

### Detailed Client Hints

The package already reads the hints browsers send on their own. To ask Chromium browsers for the detailed ones (Windows 11, the real Android model), set `DEVICE_CLIENT_HINTS_SEND=true`. Off by default. [Details](#client-hints).

### Insights, Pulse and Filament

Counts what visits your site each day (people, search engines, AI crawlers) without storing anything personal. Off by default: set `DEVICE_INSIGHTS=true`, then read it with `php artisan device:report`, a Pulse card or a Filament widget. [Details](#insights-whats-visiting).

### Bot list updates

Picks up new bots between package releases. Never runs on its own: run or schedule `php artisan device:update`. [Details](#keeping-the-bot-list-current).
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

<a id="features"></a>

## Full feature list

- **Device types**: desktop, phone, tablet, TV, games console, wearable, bot or unknown, as a `DeviceType` enum. TVs and consoles are no longer "desktops".
- **Browsers**: Chrome, Edge, Firefox, Safari, Opera, Samsung Internet, Brave, Vivaldi, Yandex, DuckDuckGo, UC, Silk, Huawei, MIUI, Tizen Browser (Samsung TVs) and others, plus in-app browsers (Instagram, Facebook, Threads, TikTok, Snapchat, X, Pinterest, LinkedIn, WeChat, LINE, KakaoTalk, NAVER, Daum, the Google app) and Android web views. Edge and the other Chromium browsers are never mistaken for Chrome.
- **Operating systems**: Windows (10 vs 11 with Client Hints), macOS, iOS, iPadOS, Android, Fire OS, HarmonyOS, Chrome OS, Linux distributions, KaiOS, Tizen, webOS and more, with versions.
- **Engines**: Blink, WebKit, Gecko, EdgeHTML, Trident, Presto.
- **Maker and model** for Android phones and tablets, iPhones, iPads, Macs, TVs and consoles, when the User-Agent or Client Hints give it away.
- **Bots, sorted by what they're for**: search engines, AI training crawlers, AI search, AI assistants fetching for a person, link previews, SEO tools, monitors, feed readers, archivers and HTTP clients. GPTBot, ClaudeBot, PerplexityBot, Google-Extended, Bytespider, CCBot, Meta-ExternalAgent and friends included.
- **User-Agent Client Hints**: `Sec-CH-UA`, `-Mobile`, `-Platform`, `-Platform-Version`, `-Model`, `-Full-Version-List`, `-Form-Factors`, `-Arch` and `-Bitness`, used when present, plus a middleware (or one config switch) that asks browsers for them.
- **Bot verification**: `Device::bot()->isVerified()` checks Googlebot, Bingbot, GPTBot, ClaudeBot, Applebot, PerplexityBot, CCBot, Amazonbot and others against the IP ranges their operators publish (synced weekly by a command), and optionally by reverse and forward DNS. No network call during a request unless you turn DNS on.
- **AI crawler rules**: allow, block (403) or throttle (429) training crawlers, AI search, AI assistants and search engines by category or by name, and block bots that fail verification, with the `device.ai` middleware. `php artisan device:robots` writes the matching `robots.txt` (with the tokens operators document, such as Google-Extended) and an `llms.txt` stub.
- **Insights: what's visiting** (opt-in): daily counts of humans and each kind of bot, in your cache or one small table, with `php artisan device:report`, a [Laravel Pulse](https://pulse.laravel.com) card and a [Filament](https://filamentphp.com) widget. No IP addresses, User-Agents or URLs are kept.
- **Bot list updates between releases**: `php artisan device:update` downloads the latest list from this repository, checks its SHA-256 checksum and contents, and uses it only while it's newer than the one built in. Never runs unless you run or schedule it.
- **iPads that pretend to be Macs**: recognised when the browser gives it away, and flagged as "might be an iPad" when it doesn't. An optional one-line script settles it.
- **Blade directives**: `@mobile`, `@phone`, `@tablet`, `@desktop`, `@bot`, `@device('tv', 'console')`, each with its `@else` and `@unless` forms.
- **Fast**: about 70 µs to parse a new User-Agent and 3 µs to answer one already seen, measured on a Raspberry Pi 5 (PHP 8.4, JIT on) with `php bin/benchmark`. Answers are remembered for the rest of the request under PHP-FPM, for the life of the worker under Octane or a queue worker, and across both in your cache store if you set one.
- **Small**: one runtime dependency, [Mobile Detect](https://github.com/serbanghita/Mobile-Detect), for the long tail of phones and tablets.
- **Drop-in for jenssegers/agent**: `Ruvelo\Device\Agent`, the `Agent` facade and alias, magic `isIphone()` methods and all, and `vendor/bin/device-migrate` to [move an app over](#moving-from-jenssegersagent) in one command.

## Moving from jenssegers/agent

This package is the maintained successor to [jenssegers/agent](https://github.com/jenssegers/agent), which has had no release since June 2020. The `Agent` class keeps its method names and answers, so switching is a change of import, and one command makes it:

```bash
composer remove jenssegers/agent --no-scripts
composer require ruvelo/laravel-device --no-scripts
vendor/bin/device-migrate
composer dump-autoload
```

`device-migrate` rewrites `Jenssegers\Agent\Agent` and `Jenssegers\Agent\Facades\Agent` wherever your PHP and Blade files name them (imports, `new`, `::class`, `@inject`, docblocks, the alias in `config/app.php`), and takes `Jenssegers\Agent\AgentServiceProvider` out of `bootstrap/providers.php` or `config/app.php`. It lists the files first and asks before writing; `--dry-run` only lists them, `--path=app` limits it to some directories. Where no one can answer (CI, a script, `--no-interaction`), pass `--force`: without it, it writes nothing and exits with 1. Then it points at the lines worth a look:

- calls whose answers [changed on purpose](#what-changed-on-purpose), such as `isChrome()`, `is('Chrome')` or `is('mobile')`;
- `Jaybizzle\CrawlerDetect` and `Mobile_Detect`, which came with jenssegers/agent's own dependencies and leave with it;
- anything it couldn't rewrite, such as a grouped `use Jenssegers\Agent\{...}`.

Why the order and `--no-scripts`: the two packages can't be installed together (jenssegers/agent needs Mobile Detect 2, this package Mobile Detect 4), and an app that still names the old provider can't boot once it's gone, so `php artisan` can't run until the references are fixed. `vendor/bin/device-migrate` doesn't boot Laravel; `composer dump-autoload` then runs the usual `package:discover`. If the app boots fine, `php artisan device:migrate` does the same. If another package you use requires jenssegers/agent, Composer will refuse to install this one next to it: `composer why jenssegers/agent` names it.

By hand, it's this:

```diff
- use Jenssegers\Agent\Agent;
+ use Ruvelo\Device\Agent;

- use Jenssegers\Agent\Facades\Agent;
+ use Ruvelo\Device\Facades\Agent;
```

The package registers the `Agent` alias too, so `Agent::isMobile()` in Blade keeps working without changes. `app('agent')`, `new Agent()` and `new Agent($headers, $userAgent)` behave as before. jenssegers/agent's own test suite runs, unchanged, in [`tests/Unit/JenssegersCompatibilityTest.php`](tests/Unit/JenssegersCompatibilityTest.php).

Every public method of jenssegers/agent and of the Mobile Detect 2 class it extended, and what it does here. "Same" means the same answers for the same input; the exceptions are spelt out.

| jenssegers/agent | Here | Typed API |
|---|---|---|
| `isMobile($ua, $headers)` | Same: phones and tablets, from the User-Agent, bots included (Googlebot Smartphone is mobile). Mobile Detect 2 also said mobile for WAP-era headers such as `X-Wap-Profile`; that check is `checkHttpHeadersForMobile()` now | `$device->isMobile()`; `formFactor()->isMobile()` for bots too |
| `isTablet()`, `isPhone()` | Same, bots included | `$device->isTablet()`, `isPhone()` |
| `isDesktop()` | Changed: false for TVs, consoles and watches | `$device->isDesktop()` |
| `isRobot()` | Same, from this package's bot list instead of crawler-detect's: more AI crawlers, fewer obscure ones | `$device->isBot` |
| `robot()` | Same form ("Googlebot", "Curl", "Facebookexternalhit"), from this package's list, so some names differ | `$device->botName`, `botCategory` |
| `browser()` | Same names ("Chrome", "IE", "Edge"...), plus browsers it called Chrome or Safari: Samsung Internet, Brave, Yandex, DuckDuckGo, in-app browsers, Tizen Browser | `$device->browser->name` |
| `platform()` | Same names ("Windows", "OS X", "AndroidOS", "iOS") | `$device->os->name` ("macOS", "Android", "iPadOS") |
| `version($name, $type)` | Same, from the same patterns; `false` and `null` give `false`. With Client Hints, the browser's real full version ("141.0.7390.66") instead of the frozen "141.0.0.0" | `$device->browser->version`, `$device->os->version` |
| `device()` | Same (Mobile Detect's names: "iPhone", "Nexus", "Macintosh") | `$device->brand`, `$device->model` |
| `deviceType()` | Changed: "other" for TVs, consoles and watches; otherwise the same ("desktop", "phone", "tablet", "robot") | `$device->type` |
| `languages()` | Same | `$device->languages` |
| `is($key, $ua, $headers)`, `isIphone()` and other magic methods | Same for systems and devices. Changed: browser names are exact, and device types have keys (see below) | `$device->os->is('Windows')` |
| `match($regex, $ua)`, `getMatchingRegex()`, `getMatchesArray()` | Same | |
| `getCrawlerDetect()` | A stand-in with `isCrawler($ua)` and `getMatches()` over this package's bot list, not `Jaybizzle\CrawlerDetect` | `$device->isBot` |
| `getRules()`, `getDetectionRulesExtended()`, `getBrowsers()`, `getOperatingSystems()`, `getPlatforms()`, `getDesktopDevices()`, `getPhoneDevices()`, `getTabletDevices()`, `getProperties()` | The same shape, with Mobile Detect 4's rules instead of 2's | |
| `new Agent($headers, $ua)`, `setUserAgent()`, `getUserAgent()` | Same. `setUserAgent(null)` reads the headers again | `Device::fromUserAgent($ua, $headers)` |
| `setHttpHeaders()`, `getHttpHeaders()`, `getHttpHeader()` | Same; new headers reset the User-Agent. Null reads the current request (Mobile Detect 2 read `$_SERVER`) | |
| `getUaHttpHeaders()`, `getMobileHeaders()`, `checkHttpHeadersForMobile()`, `getCfHeaders()`, `prepareVersionNo()` | Same | |
| `getScriptVersion()` | Mobile Detect 4's version, not 2's | |
| `setCfHeaders()` | Gone: CloudFront's headers are read from `setHttpHeaders()` | |
| `setDetectionType()` | Gone: `isMobile()` always means phones and tablets | `is('tv')`, `is('console')`, `$device->type` |
| `mobileGrade()` | Gone: its A/B/C grades describe 2012 browsers | `$device->browser->atLeast()` |
| `getUserAgents()`, `getUtilities()`, `getMobileDetectionRules()`, `getMobileDetectionRulesExtended()` | Gone: Mobile Detect 4 dropped them | `getBrowsers()`, `getRules()` |
| `VERSION_TYPE_STRING`, `VERSION_TYPE_FLOAT` | Same | |
| `MOBILE_GRADE_*`, `DETECTION_TYPE_*`, `VERSION`, `VER` | Gone, with the methods above | |
| | `toDevice()` | the typed object for this agent |

`device-migrate` points out calls to the methods that are gone and to `getCrawlerDetect()`.

#### What changed, on purpose

- **Browser checks are exact.** `isChrome()` and `is('Chrome')` are false on Edge, Opera, Samsung Internet and Brave; `isSafari()` and `is('Safari')` are false on Chrome; `is('Mozilla')` is no longer true for every browser. `browser()` names Samsung Internet, Yandex, DuckDuckGo, the in-app browsers and Samsung TVs' Tizen Browser instead of calling them Chrome or Safari.
- **iPads asking for desktop sites** are tablets when the browser gives it away (Chrome, Firefox and Edge for iPad say so), and with [`@detectIpad`](#ipads).
- **TVs, consoles and watches** are no longer desktops. `deviceType()` calls them "other".
- **`is()` knows device types.** `is('mobile')`, `is('desktop')`, `is('tablet')`, `is('phone')`, `is('robot')` and `is('wearable')` answer for the type; jenssegers/agent had no rules by those names, so it always said false. `is('tv')`, `is('watch')` and `is('bot')` use this package's detection instead of Mobile Detect 2's short patterns.
- **Robots** come from this package's own list instead of [jaybizzle/crawler-detect](https://github.com/JayBizzle/Crawler-Detect). It's shorter but current, and sorted into categories; anything calling itself a bot, crawler or spider is still caught. If you depended on an obscure crawler being named, check `robot()` for it.
- **Client Hints** are read when the browser sends them.
- **One Agent per request**, so it's safe under Octane.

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

`@mobile` means phones and tablets, as in jenssegers/agent; use `@phone` for phones only. Every directive has `@else…`, `@unless…` and `@end…` forms. To use `$device` in every view, add the `device.share` middleware (`device.share:visitor` names the variable `$visitor`). The directives are registered when Blade is first used, so an API or a queue worker that never renders a view doesn't pay for them; `blade_directives => false` leaves them out.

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

A bot's `type` is always `DeviceType::Bot`, so `@mobile` and `$device->isMobile()` are false for crawlers. Many crawl as a phone, though, and `formFactor()` tells which: `Phone` for Googlebot Smartphone, AdsBot-Google-Mobile or Lighthouse's mobile run, `Desktop` for Lighthouse on desktop, `Unknown` for bots that don't say. To serve crawlers the same page a phone gets:

```php
$device->formFactor()->isMobile();   // true for people on phones and tablets, and for Googlebot Smartphone
```

The `Agent` does this already: `Agent::isMobile()` is true for Googlebot Smartphone, as it was in jenssegers/agent.

A User-Agent is only a claim: anyone can send "Googlebot". If you grant crawlers anything, [verify them](#verifying-bots). Google-Extended and Applebot-Extended are robots.txt names; their owners crawl as Googlebot and Applebot, so expect them only from impostors.

### Keeping the bot list current

New AI crawlers appear every month. Between package releases, `php artisan device:update` fetches the list published in this repository ([`resources/bots.json`](resources/bots.json)) and stores it in `storage/app/device/bots.json`:

```
php artisan device:update            # download, check and store, if newer
php artisan device:update --status   # which list is in use
php artisan device:update --reset    # delete the download, back to the built-in list
```

Before anything is stored, the download must match its published SHA-256 checksum (`bots.json.sha256`), be in a format this version reads, have only patterns that compile, and still file Googlebot, GPTBot and ChatGPT-User correctly while leaving about 30 real visitors alone (Chrome, Safari, Samsung Internet, in-app browsers, apps, TVs, consoles). Anything wrong leaves the current list in place and the command exits non-zero. A stored list is used only while it's newer than the one built into the package, so `composer update` always wins. It's checked against the same visitors again when it's loaded (once per file, if the app has a cache): a missing file falls back to the built-in list silently, and a damaged one, or one that now takes people for bots, falls back with a warning in the log (once a day) and a note in `device:update --status`.

It never runs by itself: [schedule it](#installation) if you want it. Under Octane or a queue worker, restart the workers after an update; they read the list once.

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

`$device->usedClientHints` tells you whether hints changed the answer. Where the User-Agent knows better, it wins: in-app browsers (Instagram, Facebook, TikTok...) send their web view's brands, Vivaldi and Electron apps send only "Chromium", so their User-Agent names them.

Good to know:

- Browsers only send hints over HTTPS (and to `localhost`).
- The first request of a visit only has the three basic hints. List a hint in `client_hints.critical` to have the browser retry that first request with it; that costs a round trip, once.
- Safari and Firefox don't send Client Hints. For them the User-Agent is still the source, and it hasn't been frozen the same way, except where noted below.
- If a CDN caches pages that differ by device, add the hints you rely on to the `Vary` header.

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
- During a request nothing touches the network, unless you set `bots.verification.dns` to `true`. Then an IP not in the ranges, or an operator verified by DNS only (Yandex), is checked by reverse DNS, a domain check and a forward lookup back to the same IP. Answers are cached for a day, misses included.
- **DNS lookups have no timeout of their own.** PHP's `gethostbyaddr()` and `dns_get_record()` wait as long as the system resolver does: with glibc's defaults, up to 5 seconds per nameserver and try, so a slow or unreachable DNS server can hold a request for 10 seconds or more, once per uncached IP. Insights checks after the response is sent, but `isVerified()` and per-bot throttling check during the request. If you turn DNS on, use a nearby caching resolver (systemd-resolved, dnsmasq, unbound), shorten the resolver's wait with `options timeout:1 attempts:1` in `/etc/resolv.conf` (or `RES_OPTIONS="timeout:1 attempts:1"` in PHP-FPM's environment), or bind your own `Ruvelo\Device\Bots\DnsResolver` with a timeout. The IP ranges need no DNS at all.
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

Bots are named by the robots.txt token their operator documents, which isn't always their User-Agent name: `Google-Extended`, `Applebot-Extended`, `bingbot`, `Yandex`, `AdsBot-Google` (which ignores `User-agent: *`), `facebookexternalhit`. Only `block` can be said in robots.txt; throttling and verification are the middleware's job. Fetchers acting for a person that their operators say ignore robots.txt (Google's user-triggered fetchers, Claude-Agent) are left out. Add your own paths with `ai.robots.disallow` and your sitemap with `ai.robots.sitemap`. To say what crawlers may do with your pages once fetched, set `ai.robots.content_signal` to `['search' => true, 'ai-input' => true, 'ai-train' => false]`: it adds `Content-Signal: search=yes, ai-input=yes, ai-train=no` under `User-agent: *` ([Content Signals](https://contentsignals.org)). It's a statement of preference, not something crawlers must obey, and not every operator reads it.

Set `ai.routes` to `true` to serve both files from the config instead, always in sync with it. Delete `public/robots.txt` then: the web server answers before Laravel does. The llms.txt stub ([llmstxt.org](https://llmstxt.org)) takes its title, summary and links from `ai.llms`.

## Insights: what's visiting

How much of your traffic is people, and how much is search engines, AI crawlers or HTTP scripts? Turn on Insights and the package counts every web request into a daily bucket:

```
DEVICE_INSIGHTS=true
```

For traffic you've already served, `php artisan device:analyze /var/log/nginx/access.log` gives the same split from an access log, without turning anything on.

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

**Verified and unverified bots.** Out of the box, Insights asks the package's own [bot verification](#verifying-bots) about each bot and counts it as `bot:search:verified` or `bot:search:unverified` (an impostor), and so on. That starts once there's something to check against: synced IP ranges (`device:sync-bot-ranges`) or DNS checks (`bots.verification.dns`). Before that, and for bots whose operator publishes no method (Meta's, for instance), the bucket stays plain `bot:search`. Set `insights.verify_bots` to `false` to never split. To use your own check instead, return `true`, `false` or `null` (can't tell):

```php
// AppServiceProvider::boot()
use Illuminate\Http\Request;
use Ruvelo\Device\Device;
use Ruvelo\Device\Insights\Insights;

app(Insights::class)->verifyBotsUsing(
    fn (Device $device, ?Request $request): ?bool => $device->botName === 'Googlebot' ? $request?->bot()->isVerified() : null,
);
```

The check runs after the response is sent; with DNS checks on, their answers are cached. Only the result is counted: the IP address is never stored.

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

**Translations.** The Pulse card's text goes through Laravel's translator, under `device::pulse`. Publish the English file and add your locale beside it:

```
php artisan vendor:publish --tag=device-lang
```

That copies it to `lang/vendor/device/en/pulse.php`; add `fr/pulse.php` (or any locale) next to it. `device:report` and `device:analyze` stay in English.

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
| `formFactor()` | `DeviceType` | The hardware the User-Agent describes: the `type` for people; for bots, the device they say they are (`Phone` for Googlebot Smartphone), or `Unknown` |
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

For bots, `bot` is `{"name": "GPTBot", "category": "ai-crawler"}`, with `"form_factor": "phone"` added for a bot that says what device it is. When the browser sent `Sec-CH-UA-Arch` or `-Bitness`, `architecture` and `bitness` are added after `user_agent`. `Device::fromArray()` reads it all back.

### Middleware

| Alias | Class | Does |
|---|---|---|
| `device.share` | `Http\Middleware\ShareDevice` | Shares `$device` (or the name you pass) with every view |
| `device.hints` | `Http\Middleware\RequestClientHints` | Sends `Accept-CH` (and `Critical-CH`) to ask for Client Hints. Added to `web` by `client_hints.send` |
| `device.ai` | `Http\Middleware\ApplyAiRules` | Allows, blocks or throttles bots by the `ai` config |
| `device.insights` | `Http\Middleware\CountVisits` | Counts the request for [Insights](#insights-whats-visiting) when `insights.enabled` is on. Added to `insights.middleware_groups` automatically |

### Commands

| Command | Does |
|---|---|
| `device:sync-bot-ranges` | Downloads the operators' IP ranges for bot verification. `--only=` picks sources, operators or bots. Schedule it weekly |
| `device:robots` | Prints robots.txt rules from the `ai` config; `--llms` for the llms.txt stub, `--write` (and `--force`, `--path=`) to write the file |
| `device:report {--days=7} {--json}` | Prints the Insights counters, one row per day |
| `device:update {--url=} {--force} {--status} {--reset}` | Downloads, checks and stores the latest bot list |
| `device:analyze <log> {--format=combined} {--top=10} {--json}` | Reads an access log (nginx's or Apache's combined format, gzipped or not; `--format=user-agents` for one User-Agent per line) and shows how much of it is people, search engines, AI crawlers and other bots, the top AI crawlers, bots, browsers and systems. Memory stays the same however long the log. Claimed bots are checked against the IP ranges `device:sync-bot-ranges` saved, if any; never by DNS, so it makes no network calls |
| `device:explain "<user-agent>" {--hint=*} {--json}` | Shows what a User-Agent is detected as and why: the bot rule, its category and operator, the browser and system rules, the Client Hints used or ignored, and what decided the device type. `--hint=` adds a request header, as `Name=value` (`--hint='Sec-CH-UA-Mobile=?0'`). `Detector::explain()` returns the same, for code; the wording of the steps may change between releases |
| `device:migrate {--dry-run} {--force} {--path=*}` | Moves the app from jenssegers/agent: rewrites class names, removes the old provider, points out what to check. Also `vendor/bin/device-migrate`, which runs without booting Laravel |

### Events and exceptions

Detection changes nothing, so there are no events. Exceptions implement `Ruvelo\Device\Exceptions\DeviceException`: `InvalidDeviceType` (an unknown name passed to `is()` or `@device`), `UnknownMethod` (a magic method on `Agent` that doesn't start with "is"; still a `BadMethodCallException`, as before) and `InvalidBotList` (a bot list that fails its checks; `device:update` catches it and reports it).

### In your tests

`Ruvelo\Device\Testing\UserAgents` holds real, current User-Agents, so you don't have to collect them: browsers (`CHROME_WINDOWS`, `CHROME_MAC`, `EDGE_WINDOWS`, `FIREFOX_WINDOWS`, `FIREFOX_LINUX`, `SAFARI_MAC`), phones and tablets (`IPHONE`, `CHROME_IPHONE`, `INSTAGRAM_IPHONE`, `IPAD`, `CHROME_ANDROID`, `FIREFOX_ANDROID`, `SAMSUNG_GALAXY`, `ANDROID_TABLET`), `SMART_TV`, `PLAYSTATION`, and bots (`GOOGLEBOT`, `GOOGLEBOT_SMARTPHONE`, `BINGBOT`, `APPLEBOT`, `GPTBOT`, `CHATGPT_USER`, `OAI_SEARCHBOT`, `CLAUDEBOT`, `CLAUDE_USER`, `PERPLEXITYBOT`, `FACEBOOK_PREVIEW`, `HEADLESS_CHROME`, `CURL`). `UserAgents::bot('GPTBot')` gives one by bot name.

The `InteractsWithDevice` trait makes the next requests come from one of them:

```php
use Ruvelo\Device\Testing\InteractsWithDevice;
use Ruvelo\Device\Testing\UserAgents;

class HomeTest extends TestCase
{
    use InteractsWithDevice;

    public function test_phones_get_the_app_banner(): void
    {
        $this->asDevice(UserAgents::IPHONE)->get('/')->assertSee('Get the app');
    }

    public function test_training_crawlers_are_blocked(): void
    {
        $this->asBot('GPTBot')->get('/articles/1')->assertForbidden();
    }

    public function test_android_tablets(): void
    {
        // Client Hints, or any other header, as the second argument.
        $this->asDevice(UserAgents::CHROME_ANDROID, ['Sec-CH-UA-Mobile' => '?0'])->get('/')->assertSee('tablet layout');
    }
}
```

The headers go on every later request in the test, and on the current request too, so `Device::fromRequest()` and the `Agent` facade answer for that device in code you call directly. `asBot()` throws for a name it has no User-Agent for; pass a real one to `asDevice()` then.

For bot verification, swap the DNS resolver so no test touches the network, and fake the operators' files with `Http::fake()` before running `device:sync-bot-ranges`:

```php
use Ruvelo\Device\Bots\DnsResolver;
use Ruvelo\Device\Testing\FakeDns;

$this->app->instance(DnsResolver::class, new FakeDns(
    reverse: ['66.249.66.1' => 'crawl-66-249-66-1.googlebot.com'],
    forward: ['crawl-66-249-66-1.googlebot.com' => ['66.249.66.1']],
));
```

### In production

- **Proxies and CDNs**: verification and per-bot throttling read `$request->ip()`. Configure [trusted proxies](https://laravel.com/docs/requests#configuring-trusted-proxies) (Cloudflare, a load balancer) so it's the visitor's address.
- **Scheduler**: `Schedule::command('device:sync-bot-ranges')->weekly()`, as in [Installation](#installation). Each server reads its own ranges file, so don't add `onOneServer()` unless `bots.verification.ranges_path` points at storage they share. Run it in your deploy script too, so a fresh server starts with ranges.
- **Octane and queues**: the ranges file is re-read within a minute of a sync. Detection answers are remembered for the life of the worker (up to 500 User-Agents, the oldest dropped first) and the bot list is read once, so restart workers after `device:update`.
- **`cache.store`**: usually not worth it. Parsing a new User-Agent takes about 70 µs and answers are already remembered in memory; a Redis or database round trip often costs as much as parsing. Set it only for a fast store close to PHP, and measure with your own traffic first.
- **Route caching**: the optional `/robots.txt` and `/llms.txt` routes use a controller, so `route:cache` keeps them.
- **Cache**: throttling uses Laravel's rate limiter (the default cache store); DNS answers use `bots.verification.dns_cache_store`; Insights counters use `insights.cache_store` (or a table with the `database` driver). Counters are shared by every server using the same store.
- **Bot list updates**: `device:update` writes `bot_list.path` on the server it runs on. With several servers, run it on each (or point `bot_list.path` at shared storage), and restart Octane or queue workers afterwards: they read the list once.

### How detection works

The package keeps its own rule tables, in [`src/Detection`](src/Detection), ordered from most to least specific: bots, browsers, operating systems, then TVs, consoles, wearables and Android makers. Client Hints override the User-Agent where they're more reliable. [Mobile Detect](https://github.com/serbanghita/Mobile-Detect) (MIT, maintained) answers only what those tables don't recognise, the long tail of phones and tablets, and provides the device names behind `Agent::device()` and the magic `isNexus()`-style methods. It has no dependencies of its own beyond PSR-16, which Laravel already ships.

The bot rules are a versioned list ([`Detection/BotList`](src/Detection/BotList.php)) in one format for the built-in list and the downloaded one: `{"schema": 1, "version": "2026.12.24", "rules": [{"pattern": ..., "name": ..., "category": ...}]}`. The built-in list is written in PHP and exported to [`resources/bots.json`](resources/bots.json) by `composer bots`; a test fails if the two drift apart.

Each answer is kept in memory for as long as PHP keeps the detector: one request under PHP-FPM, the whole worker under Octane or `queue:work`, up to 500 User-Agents, so long-running workers don't grow. The bot list is matched as a few combined regular expressions rather than one per bot, so a visitor who isn't a bot costs a handful of `preg_match()` calls. `cache.store` shares answers between processes; entries are keyed by the rules' version, the bot list's version and Mobile Detect's, so an update never serves stale answers. (A test pins the rules' version to a hash of the detection code, so a change can't ship without it.)

To see which rule decided what for one User-Agent, run `php artisan device:explain "<user-agent>"`.

Found a User-Agent it gets wrong? [Open an issue](https://github.com/Ruvelo/laravel-device/issues) with the string (and the `Sec-CH-UA-*` headers, if any), or add it to [`tests/Fixtures/user-agents.php`](tests/Fixtures/user-agents.php) in a pull request.

### Laravel Boost

If your app uses [Laravel Boost](https://laravel.com/docs/boost), `php artisan boost:install` picks up this package's guidelines, so your coding agent uses `$request->device()` instead of hand-written User-Agent regexes, branches on bot categories rather than names, and uses the test User-Agents.

## Requirements

| Laravel | PHP | Tested in CI |
|---|---|---|
| 12 (12.4.1+) | 8.3, 8.4, 8.5 | yes |
| 13 | 8.3, 8.4, 8.5 | yes |

Bot verification needs no extension: `device:sync-bot-ranges` needs outbound HTTPS to the operators' sites, and the optional DNS checks use PHP's own resolver.

Optional, only for the [Insights dashboards](#integrations-pulse-and-filament): Laravel Pulse 1.4+ and Filament 4.14+ or 5 (`filament/widgets`). Neither is required; the classes that use them are only loaded when you do.

<a id="installation"></a>

## Scheduled commands

`composer require ruvelo/laravel-device` is all device detection needs: the package registers itself. Two optional features use a scheduled command:

```php
// routes/console.php
use Illuminate\Support\Facades\Schedule;

// Refresh the bot operators' IP ranges, for Device::bot()->isVerified() (and verified/unverified counts in Insights)
Schedule::command('device:sync-bot-ranges')->weekly();

// If you want it: pick up new bots between package releases (it never runs on its own)
Schedule::command('device:update')->daily();
```

Run `php artisan device:sync-bot-ranges` once now, so verification works before the first scheduled run. With `DEVICE_INSIGHTS_DRIVER=database`, Insights also needs its table: `php artisan vendor:publish --tag=device-migrations && php artisan migrate`.

<a id="configuration"></a>

## Configuration reference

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
| `insights.verify_bots` | `true` | Split bot counts into verified and unverified with [bot verification](#verifying-bots), once ranges are synced or DNS is on |
| `bot_list.path` | `storage/app/device/bots.json` (`DEVICE_BOT_LIST_PATH`) | Where `device:update` stores the downloaded list; `null` ignores downloaded lists |
| `bot_list.url` | this repository's `resources/bots.json` on `main` (`DEVICE_BOT_LIST_URL`) | Where `device:update` downloads from (https only; the checksum is read from the same URL plus `.sha256`) |
| `bot_list.timeout` | `10` | Seconds before a download gives up |
| `cache.store` | `null` (`DEVICE_CACHE_STORE`) | A cache store to share answers between requests and processes; memory only when null, which is usually fastest (see [In production](#in-production)) |
| `cache.ttl` | one week | How long cached answers live |
| `ipad_cookie` | `device_ipad` | The cookie `@detectIpad` sets; `null` turns it off |
| `max_length` | `1000` | Longer User-Agents are cut before parsing |
| `blade_directives` | `true` | Register `@mobile` and friends |
| `request_macro` | `true` | Register `$request->device()` and `$request->bot()` |
| `bots.verification.ranges_path` | `null` (`DEVICE_BOT_RANGES_PATH`) | Where `device:sync-bot-ranges` stores the ranges; `storage/app/device-bot-ranges.php` when null |
| `bots.verification.dns` | `false` (`DEVICE_BOT_DNS`) | Also verify by reverse + forward DNS. Lookups block for as long as the system resolver waits, so they are cached; see [Verifying bots](#verifying-bots) |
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
| `ai.robots.content_signal` | `null` | A `Content-Signal` line for `User-agent: *`: `['search' => true, 'ai-input' => true, 'ai-train' => false]`, or the line as a string |
| `ai.llms.title`, `ai.llms.description`, `ai.llms.sections` | app name, none, a link to the home page | The generated llms.txt |

If you published the config before this release, the new top-level keys still apply with their defaults: Laravel merges the package's config under yours. Publish again (or copy the `bots`, `ai`, `insights` and `bot_list` blocks, and `send` into `client_hints`) to change them.

## Upgrading

### From 1.0

Nothing to do: every addition is opt-in, and the API, config keys and JSON shape of 1.0 are unchanged. Worth knowing:

- **New config keys** (`bots`, `ai`, `insights`, `bot_list`, `client_hints.send`) apply with their defaults (everything allowed, DNS off, Insights off, Accept-CH not sent) even if you published the config before. [Publish it again](#configuration) or copy those blocks to change them.
- **New API**: `Device::bot()`, the `$request->bot()` macro (off with `request_macro`, like `device()`; if your app already defines a `bot` request macro, yours is kept), the `device.ai` and `device.insights` middleware aliases, and four commands (`device:sync-bot-ranges`, `device:robots`, `device:report`, `device:update`).
- **Verification** needs `php artisan device:sync-bot-ranges`, [scheduled](#installation). It writes `storage/app/device-bot-ranges.php`; nothing has to be migrated. Insights only needs a migration with the `database` driver.
- **`Device` gains `architecture` and `bitness`** (from `Sec-CH-UA-Arch` and `-Bitness`). They're `null` unless the browser sent those hints, and `toArray()` / JSON only include them when they're set.
- **`Sec-CH-UA` GREASE brands with leading punctuation**, like MDN's `"(Not(A:Brand"`, are now ignored. A Chromium build that sends only that and `"Chromium"` used to come out as a browser named "(Not(A:Brand"; it's now "Chromium".
- **The bot list now lives in one format** shared with downloads. `Bots::rules()` returns the list in use; the built-in one is `Bots::builtInRules()`.
- **Cached answers** (with `cache.store` set) are keyed by the bot list's version too, so they're recomputed once after the upgrade, and again whenever `device:update` stores a newer list.

## Questions

**Does it work with Laravel 10 or 11, or PHP 8.2?** No. It needs Laravel 12.4.1+ or 13 and PHP 8.3+, which is what CI tests, and Composer will refuse it elsewhere. On older apps, stay on jenssegers/agent until you upgrade Laravel.

**Can I use it outside Laravel?** Partly. It requires `laravel/framework`, but the detection doesn't need a booted app: `(new \Ruvelo\Device\Detector)->fromUserAgent($userAgent)` and `new \Ruvelo\Device\Agent` work with Composer's autoloader alone. Configuration, the cache, middleware, Blade and commands need Laravel. For a framework-agnostic parser, see the comparison below.

**Can it be installed next to jenssegers/agent, or Mobile Detect 2 or 3?** No. jenssegers/agent needs Mobile Detect 2 and this package needs Mobile Detect 4, which Composer can't install together; the same goes for any package that needs Mobile Detect 2 or 3. `composer why mobiledetect/mobiledetectlib` names the package holding it back. [Moving from jenssegers/agent](#moving-from-jenssegersagent) has the order that works.

**Why is my iPad a Mac?** Since iPadOS 13, Safari on an iPad asks for the desktop site and sends a Mac User-Agent, with nothing to tell them apart. Such visitors get `mightBeIpad()`; [iPads](#ipads) shows how a few lines of JavaScript confirm it. Chrome, Firefox and Edge on an iPad are caught, as they add their iOS token.

**Is Googlebot mobile?** It's a bot: `type` is `Bot`, and `$device->isMobile()` and `@mobile` are false for every bot. `formFactor()` says what it crawls as: `Phone` for Googlebot Smartphone. jenssegers/agent's `Agent::isMobile()` keeps its old answer (true). See [Bots](#bots).

**My pages are cached by a CDN or a page cache. Does that matter?** Yes: if the HTML differs by device, a cache that ignores the User-Agent serves the first visitor's version to everyone. Vary the cache on the User-Agent (or on a device class your CDN computes), and on the `Sec-CH-UA-*` hints you rely on, or render the differences with CSS and JavaScript instead.

**My Dusk tests see a bot.** Headless Chrome sends `HeadlessChrome`, which is a `Tool` bot. Give the Dusk driver a real User-Agent (`--user-agent=` in `DuskTestCase`'s Chrome options), or test device-dependent pages with [`asDevice()`](#in-your-tests) in feature tests.

**What about queued jobs?** A job has no request, so `Device::fromRequest()` there sees an empty one. Pass the User-Agent (and any hints) to the job and detect inside it: `app(Detector::class)->fromUserAgent($userAgent, $headers)`. A `Device` also survives `toArray()` and `Device::fromArray()`.

**Another package already has `@mobile` and `@desktop` Blade directives.** hisorange/browser-detect, for one, registers directives with the same names. Set `blade_directives` to `false` in `config/device.php` and this package registers none, so the other's stay.

## Compared with other packages

What each one is for, from its own documentation. No speed figures: they're measured differently and depend on the machine.

| | This package | jenssegers/agent | matomo/device-detector | whichbrowser/parser | mobiledetect/mobiledetectlib | hisorange/browser-detect |
|---|---|---|---|---|---|---|
| Kind | Laravel package | Laravel package, last released in 2020 | Framework-agnostic library | Framework-agnostic library | Framework-agnostic library | Laravel package |
| Licence | MIT | MIT | LGPL-3.0 | MIT | MIT | MIT |
| Browser, system, engine | Yes | Yes | Yes | Yes | Versions only | Yes |
| Phone or tablet | Yes | Yes (Mobile Detect 2) | Yes | Yes | Yes: what it's for | Yes |
| Brand and model | Common makers | Device names (Mobile Detect) | Yes, the most detailed | Yes | Device names | Yes |
| Bot detection | Categories (search, AI training, AI search, AI assistant...) | Yes (Crawler Detect) | Yes, with categories | Yes | No | Yes |
| Bot verification by IP or DNS | Yes | No | No | No | No | No |
| Client Hints | Yes | No | Yes | No | No | Not documented |
| jenssegers/agent's API | Yes, as `Agent` | Yes | No | No | No (version 2 was its parent class) | No |

Pick matomo/device-detector when you need the widest coverage of devices and apps and don't mind its size or the LGPL; Mobile Detect alone when phone or tablet is all you need, anywhere in PHP.

## Contributing

Pull requests are welcome, and new User-Agents most of all. Clone, `composer install`, then `composer check` runs code style (Pint), static analysis (PHPStan level 8) and the tests, exactly as CI does. After changing the bot rules, bump `BotList::BUILT_IN_VERSION` and run `composer bots` to export them to `resources/bots.json`, which is what `device:update` downloads once merged. See [CONTRIBUTING.md](CONTRIBUTING.md) and the [changelog](CHANGELOG.md).

The demo and screenshots are built from the package itself: `composer demo` writes the static demo into `build/`, and `demo/screenshots.sh` regenerates `art/`.

## Credits

Built by [François Bultez](https://github.com/francoisbultez) at [Valtry](https://valtry.co.uk/?utm_source=ruvelo&utm_medium=github&utm_campaign=laravel-device), the website security scanner, and everyone who [contributes](https://github.com/Ruvelo/laravel-device/graphs/contributors).

Thanks to [Jens Segers](https://github.com/jenssegers) for [jenssegers/agent](https://github.com/jenssegers/agent), which served the Laravel community for a decade and whose API the `Agent` class keeps, and to [Şerban Ghiţă](https://github.com/serbanghita) and the contributors of [Mobile Detect](https://github.com/serbanghita/Mobile-Detect).

## License

MIT. See [LICENSE](LICENSE).
