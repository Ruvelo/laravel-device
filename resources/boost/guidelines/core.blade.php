## ruvelo/laravel-device

Detects the visitor's device type, browser, operating system, engine, brand/model and bots (including AI crawlers) from the User-Agent and, when present, User-Agent Client Hints (`Sec-CH-UA-*`). It replaces `jenssegers/agent`: `Ruvelo\Device\Agent` and the `Agent` facade keep that package's method names and return values.

### Reading the device

Prefer the typed, immutable `Ruvelo\Device\Device` in new code. Never parse `$request->userAgent()` with your own regular expressions.

@verbatim
<code-snippet name="The current visitor" lang="php">
use Ruvelo\Device\Device;
use Ruvelo\Device\DeviceType;

$device = $request->device();               // Request macro; or Device::fromRequest($request)

$device->type;                              // DeviceType::Phone|Tablet|Desktop|Tv|Console|Wearable|Bot|Unknown
$device->isMobile();                        // phones and tablets
$device->is('tv', 'console');               // any of these types ("mobile" also works)
$device->browser->name;                     // "Chrome", "Edge", "Safari", "Samsung Internet"... or null
$device->browser->major();                  // 141 (int|null)
$device->os->name;                          // "Windows", "macOS", "iOS", "iPadOS", "Android"... or null
$device->os->atLeast(17);                   // compare major versions
$device->brand; $device->model;             // "Samsung", "SM-S938B" when knowable, else null
$device->isBot; $device->botName;           // true, "GPTBot"
$device->botCategory;                       // BotCategory::AiCrawler, Search, Social, Tool...
$device->isAiBot();                         // AiCrawler, AiSearch or AiAssistant
$device->languages;                         // ['fr-be', 'fr', 'en'] from Accept-Language
</code-snippet>
@endverbatim

- Parse a stored string with `Device::fromUserAgent($ua, $headers = [])`; headers may be `['Sec-CH-UA' => ...]` or `$_SERVER` style.
- `$device->isDesktop()` is false for TVs, consoles, bots and unknown devices; check `$device->type` when that matters.
- A bot's `type` is always `DeviceType::Bot`; `$device->formFactor()` says which device it imitates (`Phone` for Googlebot Smartphone). Serve crawlers the mobile page with `$device->formFactor()->isMobile()`.
- `$device->mightBeIpad` is true for Safari on a "Mac": iPads ask for desktop sites with a Mac User-Agent. Put `@detectIpad` in the layout's `<head>` so later requests from iPads are recognised (it sets the `device_ipad` cookie, which the package excludes from cookie encryption).
- To block or allow AI crawlers, branch on `$device->botCategory` (training crawlers are `BotCategory::AiCrawler`; fetches made for a person are `BotCategory::AiAssistant`), not on the bot's name.
- To block, allow or throttle bots site-wide, configure `device.ai` (policies per category or bot name) and use the `device.ai` middleware; generate the matching robots.txt with `php artisan device:robots`. Don't write your own User-Agent blocklist.
- A User-Agent is only a claim. To trust a crawler, use `Device::bot()->isVerified()` (or `$request->bot()`): true when the IP is in the operator's published ranges, false for an impostor, null when it can't be told. It needs `php artisan device:sync-bot-ranges`, scheduled weekly.

### Blade

@verbatim
<code-snippet name="Directives" lang="blade">
@mobile <a href="/app">Get the app</a> @endmobile   {{-- phones and tablets --}}
@phone ... @endphone  @tablet ... @endtablet  @desktop ... @enddesktop
@bot ... @endbot  @unlessbot ... @endbot
@device('tv', 'console') ... @enddevice
@detectIpad   {{-- once, in the <head> --}}
</code-snippet>
@endverbatim

Middleware aliases: `device.share` shares `$device` with every view; `device.hints` sends `Accept-CH` so Chromium browsers send the high-entropy hints (platform version, model, full version, form factor, `Sec-CH-UA-Arch`/`-Bitness` for `$device->architecture`/`bitness`) from the next HTTPS request on (`client_hints.send` adds it to the `web` group); `device.ai` applies the `ai` bot policies; `device.insights` counts visits when `insights.enabled` is on.

### Insights and the bot list

- Visit counts per day and category (humans, `bot:<category>` with `:verified`/`:unverified` once bot ranges are synced, `unknown`) come from `app(\Ruvelo\Device\Insights\Insights::class)->report($days)` (`humans()`, `bots()`, `aiBots()`, `totals()`, `series()`), or `php artisan device:report`. Don't build your own User-Agent counters.
- `php artisan device:update` refreshes the bot list between releases; schedule it rather than editing bot patterns in the app.

### Code written for jenssegers/agent

Run `vendor/bin/device-migrate --dry-run`, then `vendor/bin/device-migrate --force`, rather than editing by hand: it rewrites the class names, removes `Jenssegers\Agent\AgentServiceProvider` from provider lists, and lists the lines to check (it doesn't boot Laravel, so it works while the app can't). Then act on what it lists: require `jaybizzle/crawler-detect` if the app uses it directly, and check comparisons against `browser()`, `isChrome()` and `is('Chrome')`.

Change `Jenssegers\Agent\Agent` to `Ruvelo\Device\Agent` (and the facade to `Ruvelo\Device\Facades\Agent`); everything else keeps working, including magic `isIphone()`/`isAndroidOS()` calls. Browser checks are exact: `isChrome()` and `is('Chrome')` are false on Edge, Opera and Samsung Internet. `is('mobile')`, `is('desktop')` and the other type names answer for the device type; jenssegers/agent always said false to them. Get the typed object with `$agent->toDevice()`.

### Tests

Use the real strings in `Ruvelo\Device\Testing\UserAgents` rather than inventing User-Agents, and the `Ruvelo\Device\Testing\InteractsWithDevice` trait in feature tests:

@verbatim
<code-snippet name="Pretend to be a phone" lang="php">
use Ruvelo\Device\Testing\InteractsWithDevice;
use Ruvelo\Device\Testing\UserAgents;

$this->asDevice(UserAgents::IPHONE)->get('/')->assertSee('Get the app');
$this->asBot('GPTBot')->get('/')->assertForbidden();
$this->asDevice(UserAgents::CHROME_ANDROID, ['Sec-CH-UA-Mobile' => '?0'])->get('/');   // with Client Hints
</code-snippet>
@endverbatim

Config (`config/device.php`, publish with `--tag=device-config`): `client_hints.read`, `client_hints.send`, `client_hints.request`, `client_hints.critical`, `insights.*`, `bot_list.*`, `bots.verification.*`, `ai.*`, `cache.store`, `cache.ttl`, `ipad_cookie`, `max_length`, `blade_directives`, `request_macro`. The Pulse card's text is translatable (`--tag=device-lang`, `device::pulse`). Exceptions implement `Ruvelo\Device\Exceptions\DeviceException`.
