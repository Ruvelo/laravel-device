<?php

declare(strict_types=1);

namespace Ruvelo\Device\Detection;

use Detection\MobileDetect;
use Ruvelo\Device\BotCategory;
use Ruvelo\Device\Bots\Operators;
use Ruvelo\Device\Browser;
use Ruvelo\Device\Device;
use Ruvelo\Device\DeviceType;
use Ruvelo\Device\Engine;
use Ruvelo\Device\OperatingSystem;

/**
 * Turns a User-Agent (plus Client Hints, when the browser sent them) into a Device.
 *
 * Stateless apart from Mobile Detect, which is only asked about the long tail
 * of phones and tablets that none of our own rules recognise.
 */
final class Parser
{
    private const DESKTOP_SYSTEMS = [
        'Windows', 'macOS', 'Linux', 'Chrome OS', 'Ubuntu', 'Debian', 'Fedora', 'openSUSE',
        'Arch Linux', 'FreeBSD', 'OpenBSD', 'NetBSD', 'Solaris', 'Fuchsia',
    ];

    private const PHONE_SYSTEMS = ['Windows Phone', 'Windows Mobile', 'KaiOS', 'Symbian', 'BlackBerry OS', 'Tizen'];

    private const ANDROID_SYSTEMS = ['Android', 'Fire OS', 'HarmonyOS'];

    private ?MobileDetect $mobileDetect = null;

    /** @var list<array{0: string, 1: string}>|null What explain() collects: [step, what happened] */
    private ?array $trace = null;

    /**
     * parse(), plus what was decided at each step and why: the bot rule, the
     * browser and system rules, the Client Hints used or ignored, the reason
     * for the device type. For people reading it (device:explain), not code:
     * the wording may change.
     *
     * @param  array<string, string>  $headers  Lowercased request headers
     * @return array{device: Device, steps: list<array{0: string, 1: string}>}
     */
    public function explain(string $userAgent, ?ClientHints $hints = null, array $headers = []): array
    {
        $this->trace = [];

        try {
            $device = $this->parse($userAgent, $hints, false, $headers);

            return ['device' => $device, 'steps' => $this->trace ?? []];
        } finally {
            $this->trace = null;
        }
    }

    /**
     * @param  bool  $ipadConfirmed  The browser told us it has a touch screen (see @detectIpad)
     * @param  array<string, string>  $headers  Lowercased request headers, for CloudFront's device headers
     */
    public function parse(string $userAgent, ?ClientHints $hints = null, bool $ipadConfirmed = false, array $headers = []): Device
    {
        $hints ??= new ClientHints;
        $bot = Bots::match($userAgent);
        $browser = Browsers::match($userAgent);
        $os = OperatingSystems::match($userAgent);
        $usedHints = false;

        if ($this->trace !== null) {
            $this->traceRules($userAgent, $bot, $browser, $os);
        }

        if ($hints->present()) {
            [$browser, $os, $usedHints] = $this->applyHints($hints, $browser, $os, $userAgent);
        } elseif ($this->trace !== null) {
            $this->trace[] = ['Client Hints', 'none sent'];
        }

        $type = DeviceType::Unknown;
        $brand = $model = null;
        $mightBeIpad = false;
        $osName = $os['name'] ?? null;

        // Worked out for bots too: Googlebot Smartphone is still a phone, as
        // jenssegers/agent's isMobile() said. The type says Bot, formFactor() the rest.
        $reason = null;
        if ($userAgent === 'Amazon CloudFront') {
            $type = $this->cloudFront($headers);
            $reason = 'Amazon CloudFront replaced the User-Agent: its CloudFront-Is-*-Viewer headers decide';
        } elseif (($special = Hardware::special($userAgent)) !== null) {
            ['type' => $type, 'brand' => $brand, 'model' => $model] = $special;
            $reason = "the TV, console and wearable rule `{$special['pattern']}`";
        } elseif ($osName === 'iOS' || $osName === 'iPadOS') {
            $brand = 'Apple';
            [$type, $model] = match (true) {
                (bool) preg_match('~iPad~i', $userAgent) => [DeviceType::Tablet, 'iPad'],
                (bool) preg_match('~iPod~i', $userAgent) => [DeviceType::Phone, 'iPod touch'],
                default => [DeviceType::Phone, 'iPhone'],
            };
            $reason = "{$osName}: \"iPad\" or \"iPod\" in the User-Agent, an iPhone otherwise";
        } elseif ($osName === 'macOS' && ! $usedHints && ($ipadConfirmed || preg_match('~\b(?:CriOS|FxiOS|EdgiOS|OPiOS)/~', $userAgent))) {
            // iPadOS asks for desktop sites with a Mac User-Agent. Only the iOS
            // browsers' own tokens, or a touch screen reported by the page, give it away.
            $type = DeviceType::Tablet;
            $brand = 'Apple';
            $model = 'iPad';
            $os = ['name' => 'iPadOS', 'version' => preg_match('~Version/(\d+(?:\.\d+)?)~', $userAgent, $match) ? $match[1] : null];
            $reason = 'a Mac User-Agent with an iOS browser\'s token (CriOS, FxiOS, EdgiOS, OPiOS): an iPad asking for the desktop site';
        } elseif ($osName === 'macOS') {
            $type = DeviceType::Desktop;
            $brand = 'Apple';
            $model = 'Mac';
            $mightBeIpad = ! $usedHints && ($browser['name'] ?? null) === 'Safari';
            $reason = $mightBeIpad ? 'macOS; Safari on a Mac might be an iPad in desktop mode (mightBeIpad)' : 'macOS';
        } elseif (in_array($osName, self::ANDROID_SYSTEMS, true)) {
            $model = $hints->model ?? Hardware::androidModel($userAgent);
            $brand = Hardware::androidBrand($model, $userAgent);
            [$type, $reason] = $this->androidType($userAgent, $hints, $browser !== null);
        } elseif (in_array($osName, self::PHONE_SYSTEMS, true)) {
            [$type, $brand, $model] = $this->legacyPhone($userAgent, (string) $osName);
            $reason = "{$osName}, a phone system";
        } elseif (in_array($osName, self::DESKTOP_SYSTEMS, true)) {
            $type = DeviceType::Desktop;
            $reason = "{$osName}, a desktop system";
        } else {
            $type = $this->mobileDetectType($userAgent);
            $reason = $userAgent === '' ? 'an empty User-Agent' : 'no system recognised: Mobile Detect\'s lists of phones and tablets decide';
        }

        if ($this->trace !== null) {
            // For a bot this is its form factor: the type is bot.
            $this->trace[] = [$bot !== null ? 'Form factor' : 'Device type', $type->value.', from '.$reason];
        }

        $formFactor = null;
        if ($bot !== null) {
            $formFactor = $type;
            $type = DeviceType::Bot;
            $brand = $model = null;
            $mightBeIpad = false;
        }

        return new Device(
            type: $type,
            browser: new Browser($browser['name'] ?? null, $browser['version'] ?? null),
            os: new OperatingSystem($os['name'] ?? null, $os['version'] ?? null),
            engine: $this->engine($userAgent, $os['name'] ?? null, $hints),
            brand: $brand,
            model: $model,
            isBot: $bot !== null,
            botName: $bot['name'] ?? null,
            botCategory: $bot['category'] ?? null,
            userAgent: $userAgent,
            usedClientHints: $usedHints,
            mightBeIpad: $mightBeIpad,
            architecture: $bot === null ? $hints->architecture : null,
            bitness: $bot === null ? $hints->bitness : null,
            botFormFactor: $formFactor,
        );
    }

    /**
     * Client Hints win over the User-Agent, which Chromium has frozen, except
     * where the User-Agent is more specific: Vivaldi sends only "Chromium",
     * an in-app browser sends its web view's brands, and an Electron app
     * (Slack, VS Code) sends "Chromium" with a Chrome User-Agent.
     *
     * @param  array{name: string, version: string|null}|null  $browser
     * @param  array{name: string, version: string|null}|null  $os
     * @return array{0: array{name: string, version: string|null}|null, 1: array{name: string, version: string|null}|null, 2: bool}
     */
    private function applyHints(ClientHints $hints, ?array $browser, ?array $os, string $userAgent): array
    {
        $used = false;
        $hinted = $hints->browser();

        $inApp = in_array($browser['name'] ?? null, Browsers::IN_APP, true);

        if ($hinted !== null && ! $inApp) {
            $generic = in_array($hinted['name'], ['Chrome', 'Chromium', 'Android WebView'], true);
            $uaIsMoreSpecific = $browser !== null
                && in_array($browser['name'], Browsers::CHROMIUM_BASED, true)
                && (! in_array($browser['name'], ['Chrome', 'Chromium'], true) || str_contains($userAgent, 'Electron/'));

            if (! ($generic && $uaIsMoreSpecific)) {
                // Sec-CH-UA alone carries only the major version; the User-Agent says as much.
                if ($browser !== null && $browser['name'] === $hinted['name'] && ! str_contains((string) $hinted['version'], '.')) {
                    $hinted['version'] = $browser['version'] ?? $hinted['version'];
                }
                $browser = $hinted;
                $used = true;
                $this->note('Client Hints', "brand {$hinted['name']} ".($hinted['version'] ?? '').' used');
            } else {
                $this->note('Client Hints', "brand {$hinted['name']} ignored: the User-Agent's ".(str_contains($userAgent, 'Electron/') ? 'Electron app' : (string) $browser['name']).' is more specific');
            }
        } elseif ($hinted !== null) {
            $this->note('Client Hints', "brand {$hinted['name']} ignored: the User-Agent names an in-app browser, ".(string) $browser['name'].', and hints only name its web view');
        }

        if ($hints->platform !== null) {
            $sameSystem = $os !== null && $os['name'] === $hints->platform;
            $os = ['name' => $hints->platform, 'version' => $hints->osVersion() ?? ($sameSystem ? $os['version'] : null)];
            $used = true;
            $this->note('Client Hints', 'Sec-CH-UA-Platform'.($hints->osVersion() !== null ? ' and -Platform-Version' : '').' used: '.trim($os['name'].' '.($os['version'] ?? '')));
        }

        if ($hints->model !== null) {
            $this->note('Client Hints', "Sec-CH-UA-Model \"{$hints->model}\" used for Android's model");
        }

        return [$browser, $os, $used];
    }

    private function note(string $step, string $detail): void
    {
        if ($this->trace !== null) {
            $this->trace[] = [$step, $detail];
        }
    }

    /** @return array{0: DeviceType, 1: string} The type, and why */
    private function androidType(string $userAgent, ClientHints $hints, bool $hasBrowser): array
    {
        foreach ($hints->formFactors as $factor) {
            $type = match ($factor) {
                'watch' => DeviceType::Wearable,
                'tablet' => DeviceType::Tablet,
                'mobile' => DeviceType::Phone,
                default => null,
            };

            if ($type !== null) {
                return [$type, "Android, and Sec-CH-UA-Form-Factors says \"{$factor}\""];
            }
        }

        if ($hints->mobile !== null) {
            // Chrome on an Android tablet sends "?0".
            return $hints->mobile
                ? [DeviceType::Phone, 'Android, and Sec-CH-UA-Mobile is ?1']
                : [DeviceType::Tablet, 'Android, and Sec-CH-UA-Mobile is ?0, as Chrome sends on tablets'];
        }

        return match (true) {
            (bool) preg_match('~\bMobile\b|Opera Mini|Opera Mobi~i', $userAgent) => [DeviceType::Phone, 'Android with "Mobile" in the User-Agent'],
            // By convention Android browsers drop "Mobile" on tablets. Apps
            // and libraries (Dalvik, an app's own User-Agent) follow no such
            // convention: Mobile Detect's lists of models decide.
            $hasBrowser => [DeviceType::Tablet, 'Android without "Mobile": browsers leave it out on tablets'],
            default => [$this->mobileDetectType($userAgent), 'Android with no browser in the User-Agent: Mobile Detect\'s lists of models decide'],
        };
    }

    /**
     * @param  array{name: string, category: BotCategory, token: string}|null  $bot
     * @param  array{name: string, version: string|null}|null  $browser
     * @param  array{name: string, version: string|null}|null  $os
     */
    private function traceRules(string $userAgent, ?array $bot, ?array $browser, ?array $os): void
    {
        $list = BotList::active();
        $index = $list->find($userAgent);

        $this->trace[] = ['Bot', match (true) {
            $bot === null => 'no: no rule matches, and it doesn\'t call itself a bot',
            $index !== null => "{$bot['name']} ({$bot['category']->value}), rule `{$list->rules[$index][0]}` of the bot list {$list->version} ({$list->source})",
            $bot['token'] === 'compatible' => "{$bot['name']} ({$bot['category']->value}): \"(compatible; ... http...)\" with a link, as bots write it",
            default => "{$bot['name']} ({$bot['category']->value}): not in the list, but it calls itself a bot, crawler, spider or scraper",
        }];

        if ($bot !== null) {
            $operator = Operators::forBot($bot['name']);
            $this->trace[] = ['Operator', $operator === null
                ? 'publishes no way to check it: Device::bot()->isVerified() gives null'
                : $operator['operator'].', checked by '.implode(' or ', array_filter([
                    $operator['sources'] !== [] ? 'its published IP ranges' : null,
                    $operator['dns'] !== [] ? 'reverse DNS ('.implode(', ', $operator['dns']).')' : null,
                ])).' ('.$operator['docs'].')'];
        }

        foreach (['Browser' => [$browser, Browsers::rules()], 'System' => [$os, OperatingSystems::rules()]] as $step => [$found, $rules]) {
            $rule = null;
            foreach ($rules as [$name, $pattern]) {
                if (preg_match('~'.$pattern.'~i', $userAgent)) {
                    $rule = $pattern;

                    break;
                }
            }

            $this->trace[] = [$step, $found === null
                ? 'none recognised'
                : trim($found['name'].' '.($found['version'] ?? '')).($rule !== null ? ", rule `{$rule}`" : '')];
        }
    }

    /**
     * @return array{0: DeviceType, 1: string|null, 2: string|null}
     */
    private function legacyPhone(string $userAgent, string $os): array
    {
        if (preg_match('~RIM Tablet OS|PlayBook~i', $userAgent)) {
            return [DeviceType::Tablet, 'BlackBerry', 'PlayBook'];
        }

        if ($os === 'BlackBerry OS') {
            return [DeviceType::Phone, 'BlackBerry', preg_match('~BlackBerry ?(\d{4})~', $userAgent, $m) ? 'BlackBerry '.$m[1] : null];
        }

        if (preg_match('~(NOKIA|Microsoft|HTC|SAMSUNG); ?([^;)]+)~i', $userAgent, $m)) {
            return [DeviceType::Phone, ucfirst(strtolower($m[1])) === 'Htc' ? 'HTC' : ucfirst(strtolower($m[1])), trim($m[2])];
        }

        if ($os === 'Tizen') {
            return [$this->mobileDetectType($userAgent) === DeviceType::Tablet ? DeviceType::Tablet : DeviceType::Phone, 'Samsung', null];
        }

        return [DeviceType::Phone, null, null];
    }

    /** The long tail: feature phones and obscure tablets Mobile Detect knows about. */
    private function mobileDetectType(string $userAgent): DeviceType
    {
        if ($userAgent === '') {
            return DeviceType::Unknown;
        }

        $detect = $this->mobileDetect ??= new MobileDetect(null, ['autoInitOfHttpHeaders' => false]);
        $detect->setUserAgent($userAgent);

        return match (true) {
            $detect->isTablet() => DeviceType::Tablet,
            $detect->isMobile() => DeviceType::Phone,
            default => DeviceType::Unknown,
        };
    }

    /**
     * Behind Amazon CloudFront the User-Agent is replaced, but CloudFront can
     * forward its own verdict in CloudFront-Is-*-Viewer headers.
     *
     * @param  array<string, string>  $headers
     */
    private function cloudFront(array $headers): DeviceType
    {
        return match ('true') {
            $headers['cloudfront-is-smarttv-viewer'] ?? null => DeviceType::Tv,
            $headers['cloudfront-is-tablet-viewer'] ?? null => DeviceType::Tablet,
            $headers['cloudfront-is-mobile-viewer'] ?? null => DeviceType::Phone,
            $headers['cloudfront-is-desktop-viewer'] ?? null => DeviceType::Desktop,
            default => DeviceType::Unknown,
        };
    }

    private function engine(string $userAgent, ?string $os, ClientHints $hints): Engine
    {
        $version = fn (string $pattern): ?string => preg_match($pattern, $userAgent, $m) ? Version::clean($m[1]) : null;

        // Every browser on iOS and iPadOS has to use WebKit.
        if (($os === 'iOS' || $os === 'iPadOS') && str_contains($userAgent, 'AppleWebKit')) {
            return new Engine('WebKit', $version('~AppleWebKit/([\d.]+)~'));
        }

        return match (true) {
            (bool) preg_match('~\bEdge/[\d.]+~', $userAgent) => new Engine('EdgeHTML', $version('~\bEdge/([\d.]+)~')),
            (bool) preg_match('~Trident/|MSIE ~', $userAgent) => new Engine('Trident', $version('~Trident/([\d.]+)~')),
            (bool) preg_match('~Presto/~', $userAgent) => new Engine('Presto', $version('~Presto/([\d.]+)~')),
            $hints->chromiumVersion() !== null => new Engine('Blink', $hints->chromiumVersion()),
            // Samsung TVs since 2020: "(KHTML, like Gecko) 94.0.4606.31/7.0", the Chromium version first.
            (bool) preg_match('~\bTizen\b.*?\(KHTML, like Gecko\) (\d+(?:\.\d+){3})/~', $userAgent, $m) => new Engine('Blink', Version::clean($m[1])),
            (bool) preg_match('~\b(?:Chrome|CrMo|Chromium)/(\d+)~', $userAgent, $m) && (int) $m[1] >= 28 => new Engine('Blink', $version('~\b(?:Chrome|CrMo|Chromium)/([\d.]+)~')),
            (bool) preg_match('~Gecko/~', $userAgent) && ! str_contains($userAgent, 'like Gecko') => new Engine('Gecko', $version('~\brv:([\d.]+)~')),
            str_contains($userAgent, 'AppleWebKit') => new Engine('WebKit', $version('~AppleWebKit/([\d.]+)~')),
            str_contains($userAgent, 'KHTML') => new Engine('KHTML'),
            default => new Engine,
        };
    }
}
