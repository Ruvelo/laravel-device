<?php

declare(strict_types=1);

namespace Ruvelo\Device;

use Detection\MobileDetect;
use Illuminate\Container\Container;
use Illuminate\Http\Request;
use Ruvelo\Device\Detection\Bots;
use Ruvelo\Device\Detection\Browsers;
use Ruvelo\Device\Detection\Headers;
use Ruvelo\Device\Exceptions\UnknownMethod;

/**
 * A drop-in replacement for Jenssegers\Agent\Agent: the same methods with the
 * same return values, so moving over is a change of import. Underneath it
 * runs this package's detection, so newer browsers, iPadOS, Edge, AI crawlers
 * and Client Hints are handled. For new code, prefer the typed Device object.
 *
 * Rule lists, version() and languages() follow jenssegers/agent by Jens
 * Segers (MIT), which this class is modelled on.
 *
 * @phpstan-consistent-constructor
 *
 * @method bool isAndroidOS()
 * @method bool isiOS()
 * @method bool isiPadOS()
 * @method bool isWindows()
 * @method bool isOSX()
 * @method bool isLinux()
 * @method bool isChromeOS()
 * @method bool isiPhone()
 * @method bool isiPad()
 * @method bool isMacintosh()
 * @method bool isSamsung()
 * @method bool isNexus()
 * @method bool isChrome()
 * @method bool isFirefox()
 * @method bool isSafari()
 * @method bool isEdge()
 * @method bool isOpera()
 * @method bool isIE()
 * @method bool isSamsungInternet()
 * @method bool isTV()
 * @method bool isConsole()
 * @method bool isWatch()
 */
class Agent
{
    public const VERSION_TYPE_STRING = 'text';

    public const VERSION_TYPE_FLOAT = 'float';

    /** @var array<string, string> */
    protected static array $desktopDevices = [
        'Macintosh' => 'Macintosh',
    ];

    /** @var array<string, string> */
    protected static array $additionalOperatingSystems = [
        'Windows' => 'Windows',
        'Windows NT' => 'Windows NT',
        'OS X' => 'Mac OS X',
        'Debian' => 'Debian',
        'Ubuntu' => 'Ubuntu',
        'Macintosh' => 'PPC',
        'OpenBSD' => 'OpenBSD',
        'Linux' => 'Linux',
        'ChromeOS' => 'CrOS',
    ];

    /** @var array<string, string> */
    protected static array $additionalBrowsers = [
        'Opera Mini' => 'Opera Mini',
        'Opera' => 'Opera|OPR',
        'Edge' => 'Edge|Edg',
        'Coc Coc' => 'coc_coc_browser',
        'UCBrowser' => 'UCBrowser',
        'Vivaldi' => 'Vivaldi',
        'Samsung Internet' => 'SamsungBrowser',
        'Brave' => 'Brave',
        'Yandex Browser' => 'YaBrowser',
        'DuckDuckGo' => 'DuckDuckGo|Ddg/',
        'Chrome' => 'Chrome',
        'Firefox' => 'Firefox',
        'Safari' => 'Safari',
        'IE' => 'MSIE|IEMobile|MSIEMobile|Trident/[.0-9]+',
        'Netscape' => 'Netscape',
        'Mozilla' => 'Mozilla',
        'WeChat' => 'MicroMessenger',
    ];

    /** @var array<string, string|list<string>> */
    protected static array $additionalProperties = [
        // Operating systems
        'Windows' => 'Windows NT [VER]',
        'Windows NT' => 'Windows NT [VER]',
        'OS X' => 'OS X [VER]',
        'BlackBerryOS' => ['BlackBerry[\w]+/[VER]', 'BlackBerry.*Version/[VER]', 'Version/[VER]'],
        'AndroidOS' => 'Android [VER]',
        'ChromeOS' => 'CrOS x86_64 [VER]',

        // Browsers
        'Opera Mini' => 'Opera Mini/[VER]',
        'Opera' => [' OPR/[VER]', 'Opera Mini/[VER]', 'Version/[VER]', 'Opera [VER]'],
        'Netscape' => 'Netscape/[VER]',
        'Mozilla' => 'rv:[VER]',
        'IE' => ['IEMobile/[VER];', 'IEMobile [VER]', 'MSIE [VER];', 'rv:[VER]'],
        'Edge' => ['Edge/[VER]', 'Edg/[VER]', 'EdgA/[VER]', 'EdgiOS/[VER]'],
        'Vivaldi' => 'Vivaldi/[VER]',
        'Coc Coc' => 'coc_coc_browser/[VER]',
        'Samsung Internet' => 'SamsungBrowser/[VER]',
        'Yandex Browser' => 'YaBrowser/[VER]',
        'DuckDuckGo' => ['DuckDuckGo/[VER]', 'Ddg/[VER]'],
        'Brave' => ['Brave/[VER]', 'Chrome/[VER]'],
        'Whale' => 'Whale/[VER]',
        'Silk' => 'Silk/[VER]',
        'Huawei Browser' => 'HuaweiBrowser/[VER]',
        'MIUI Browser' => 'MiuiBrowser/[VER]',
        'Tizen Browser' => ['Tizen.*?\(KHTML, like Gecko\) [\d.]+/[VER]', 'Tizen.*?Version/[VER]'],
        'Headless Chrome' => 'HeadlessChrome/[VER]',
        'Android WebView' => 'Chrome/[VER]',
        'Chromium' => 'Chromium/[VER]',
        'Instagram' => 'Instagram [VER]',
        'Facebook' => ['FBAV/[VER]', 'FB_IAB/[VER]'],
        'Threads' => 'Barcelona [VER]',
        'Twitter' => 'Twitter for (?:iPhone|iPad)/[VER]',
        'NAVER' => 'NAVER\(inapp;[^)]*; ?[VER]\)',
        'KakaoTalk' => 'KAKAOTALK[ /][VER]',
        'Daum' => 'DaumApps/[VER]',
        'Google App' => 'GSA/[VER]',
        'iPadOS' => ['CPU OS [VER]', 'Version/[VER]'],
    ];

    /** Our browser names where jenssegers/agent used a different one. */
    private const BROWSER_NAMES = [
        'Internet Explorer' => 'IE',
        'UC Browser' => 'UCBrowser',
    ];

    /** Our operating system names where jenssegers/agent used a different one. */
    private const PLATFORM_NAMES = [
        'macOS' => 'OS X',
        'iPadOS' => 'iOS',
        'Android' => 'AndroidOS',
        'Fire OS' => 'AndroidOS',
        'Chrome OS' => 'ChromeOS',
        'BlackBerry OS' => 'BlackBerryOS',
        'Windows Phone' => 'WindowsPhoneOS',
        'Windows Mobile' => 'WindowsMobileOS',
        'Symbian' => 'SymbianOS',
    ];

    /** The headers Mobile Detect reads the User-Agent from, in order. */
    private const USER_AGENT_HEADERS = [
        'HTTP_USER_AGENT', 'HTTP_X_OPERAMINI_PHONE_UA', 'HTTP_X_DEVICE_USER_AGENT', 'HTTP_X_ORIGINAL_USER_AGENT',
        'HTTP_X_SKYFIRE_PHONE', 'HTTP_X_BOLT_PHONE_UA', 'HTTP_DEVICE_STOCK_UA', 'HTTP_X_UCBROWSER_DEVICE_UA',
    ];

    /** @var array<string, string> */
    protected array $httpHeaders = [];

    protected ?string $userAgent = null;

    protected ?string $matchingRegex = null;

    /** @var array<int|string, string>|null */
    protected ?array $matchesArray = null;

    private ?Device $device = null;

    private static ?Detector $fallbackDetector = null;

    /** As many User-Agents as the Detector remembers. */
    private const MEMORY_LIMIT = 500;

    /** @var array<string, array{0: string|false, 1: string|null, 2: array<int|string, string>|null}> */
    private static array $deviceNames = [];

    /**
     * @param  array<array-key, mixed>|null  $headers  $_SERVER-style headers (HTTP_USER_AGENT...); the current request's when null
     */
    public function __construct(?array $headers = null, ?string $userAgent = null)
    {
        $this->setHttpHeaders($headers);
        $this->setUserAgent($userAgent);
    }

    public static function fromRequest(Request $request): static
    {
        return new static(self::serverHeaders($request));
    }

    /**
     * Set the headers to read from. Null reads the current request. As in
     * Mobile Detect, new headers reset the User-Agent: it's read from them
     * again, and is empty when they have none.
     *
     * @param  array<array-key, mixed>|null  $httpHeaders
     */
    public function setHttpHeaders(?array $httpHeaders = null): void
    {
        if ($httpHeaders === null) {
            $container = Container::getInstance();
            $httpHeaders = $container->bound('request') && ($request = $container->make('request')) instanceof Request
                ? self::serverHeaders($request)
                : $_SERVER;
        }

        $this->httpHeaders = [];
        foreach ($httpHeaders as $name => $value) {
            if (is_string($name) && is_scalar($value)) {
                $this->httpHeaders[$name] = (string) $value;
            }
        }

        $this->userAgent = $this->userAgentFromHeaders();
        $this->device = null;
    }

    /** @return array<string, string> */
    public function getHttpHeaders(): array
    {
        return $this->httpHeaders;
    }

    /** A header by its HTTP name ("User-Agent") or $_SERVER name ("HTTP_USER_AGENT"). */
    public function getHttpHeader(string $header): ?string
    {
        if (! str_contains($header, '_')) {
            $header = strtoupper(str_replace('-', '_', $header));
        }

        return $this->httpHeaders[$header] ?? $this->httpHeaders['HTTP_'.$header] ?? null;
    }

    /**
     * Set the User-Agent to inspect. Null takes it from the headers again.
     */
    public function setUserAgent(?string $userAgent = null): ?string
    {
        $this->userAgent = $userAgent === null ? $this->userAgentFromHeaders() : trim($userAgent);
        $this->device = null;

        return $this->userAgent;
    }

    public function getUserAgent(): ?string
    {
        return $this->userAgent;
    }

    /** The typed Device behind this agent: the way forward from this class. */
    public function toDevice(): Device
    {
        return $this->device ??= $this->detect($this->userAgent ?? '');
    }

    /**
     * Phones and tablets, bots included: Googlebot Smartphone is mobile, as
     * in jenssegers/agent.
     *
     * @param  array<array-key, mixed>|null  $httpHeaders  $_SERVER-style headers, for this answer only
     */
    public function isMobile(?string $userAgent = null, ?array $httpHeaders = null): bool
    {
        return $this->deviceFor($userAgent, $httpHeaders)->formFactor()->isMobile();
    }

    /** @param  array<array-key, mixed>|null  $httpHeaders  $_SERVER-style headers, for this answer only */
    public function isTablet(?string $userAgent = null, ?array $httpHeaders = null): bool
    {
        return $this->deviceFor($userAgent, $httpHeaders)->formFactor() === DeviceType::Tablet;
    }

    /** @param  array<array-key, mixed>|null  $httpHeaders  $_SERVER-style headers, for this answer only */
    public function isPhone(?string $userAgent = null, ?array $httpHeaders = null): bool
    {
        return $this->deviceFor($userAgent, $httpHeaders)->formFactor() === DeviceType::Phone;
    }

    /**
     * Not a phone, tablet, robot, TV, console or watch. As in jenssegers/agent,
     * an empty or unrecognised User-Agent counts as a desktop.
     *
     * @param  array<array-key, mixed>|null  $httpHeaders  $_SERVER-style headers, for this answer only
     */
    public function isDesktop(?string $userAgent = null, ?array $httpHeaders = null): bool
    {
        return self::desktop($this->deviceFor($userAgent, $httpHeaders));
    }

    public function isRobot(?string $userAgent = null): bool
    {
        return $this->deviceFor($userAgent)->isBot;
    }

    /** "desktop", "phone", "tablet", "robot" or "other". A bot with a phone's User-Agent is a "phone", as in jenssegers/agent. */
    public function deviceType(?string $userAgent = null): string
    {
        return match (true) {
            $this->isDesktop($userAgent) => 'desktop',
            $this->isPhone($userAgent) => 'phone',
            $this->isTablet($userAgent) => 'tablet',
            $this->isRobot($userAgent) => 'robot',
            default => 'other',
        };
    }

    /** The browser name ("Chrome", "Edge", "Safari", "IE"...), or false. */
    public function browser(?string $userAgent = null): string|false
    {
        return self::browserName($this->deviceFor($userAgent));
    }

    /** The operating system name ("Windows", "OS X", "iOS", "AndroidOS"...), or false. */
    public function platform(?string $userAgent = null): string|false
    {
        return self::platformName($this->deviceFor($userAgent));
    }

    /** The device name from Mobile Detect's lists ("iPhone", "iPad", "Macintosh", "Nexus"...), or false. */
    public function device(?string $userAgent = null): string|false
    {
        // A few hundred rules: remembered per User-Agent, as the Detector does.
        $subject = $userAgent ?? (string) $this->userAgent;
        $key = static::class."\n".$subject;

        if (isset(self::$deviceNames[$key])) {
            [$name, $regex, $matches] = self::$deviceNames[$key];

            // What getMatchingRegex() and getMatchesArray() would say had the rules run again.
            if ($name !== false) {
                [$this->matchingRegex, $this->matchesArray] = [$regex, $matches];
            }

            return $name;
        }

        static $rules = [];
        $rules[static::class] ??= static::mergeRules(
            static::getDesktopDevices(),
            static::getPhoneDevices(),
            static::getTabletDevices(),
        );

        $name = $this->findDetectionRulesAgainstUA($rules[static::class], $subject);

        if (count(self::$deviceNames) >= self::MEMORY_LIMIT) {
            array_shift(self::$deviceNames);
        }
        self::$deviceNames[$key] = $name === false ? [false, null, null] : [$name, $this->matchingRegex, $this->matchesArray];

        return $name;
    }

    /** The robot's name ("Googlebot", "Bingbot", "GPTBot"...), or false. */
    public function robot(?string $userAgent = null): string|false
    {
        $bot = Bots::match($userAgent ?? $this->userAgent ?? '');

        return $bot === null ? false : ucfirst($bot['token']);
    }

    /**
     * The version of a browser, operating system or device named like the
     * other methods return them: version('Chrome'), version($agent->platform()).
     * False, as browser() and platform() return when they know nothing, gives false.
     */
    public function version(string|false|null $propertyName, string $type = self::VERSION_TYPE_STRING): string|float|false
    {
        if (! is_string($propertyName) || $propertyName === '') {
            return false;
        }

        // Chromium freezes the User-Agent; Client Hints know the full version.
        $device = $this->toDevice();
        if ($device->usedClientHints && $propertyName === $this->browser() && str_contains((string) $device->browser->version, '.')
            && ! str_ends_with((string) $device->browser->version, '.0.0.0')) {
            return $this->formatVersion((string) $device->browser->version, $type);
        }

        $properties = static::getProperties();
        if (! isset($properties[$propertyName])) {
            return false;
        }

        foreach ((array) $properties[$propertyName] as $pattern) {
            $pattern = str_replace('[VER]', '([\w._\+]+)', $pattern);

            if (preg_match('#'.$pattern.'#is', (string) $this->userAgent, $match) && ! empty($match[1])) {
                return $this->formatVersion($match[1], $type);
            }
        }

        return false;
    }

    /**
     * Accept-Language as a list, most preferred first: ['nl-nl', 'nl', 'en-us', 'en'].
     *
     * @return list<string>
     */
    public function languages(?string $acceptLanguage = null): array
    {
        return Headers::languages($acceptLanguage ?? $this->getHttpHeader('HTTP_ACCEPT_LANGUAGE'));
    }

    /**
     * Check a property: is('Windows'), is('iPhone'), is('Chrome'), is('OS X').
     * As in Mobile Detect, another User-Agent or set of headers can be given;
     * unlike Mobile Detect, they're used for this answer only.
     *
     * Browser names are exact: unlike jenssegers/agent, is('Chrome') is false
     * on Edge, Opera and Samsung Internet, and is('Safari') is false on Chrome.
     *
     * @param  array<array-key, mixed>|null  $httpHeaders  $_SERVER-style headers
     */
    public function is(string|false|null $key, ?string $userAgent = null, ?array $httpHeaders = null): bool
    {
        if (! is_string($key) || $key === '') {
            return false;
        }

        [$device, $userAgent] = $this->subject($userAgent, $httpHeaders);
        $wanted = self::key($key);

        $type = match ($wanted) {
            'tv' => $device->isTv(),
            'console' => $device->isConsole(),
            'watch', 'wearable' => $device->isWearable(),
            'bot', 'robot' => $device->isBot,
            'mobile' => $device->formFactor()->isMobile(),
            'phone' => $device->formFactor() === DeviceType::Phone,
            'tablet' => $device->formFactor() === DeviceType::Tablet,
            'desktop' => self::desktop($device),
            default => null,
        };

        if ($type !== null) {
            return $type;
        }

        if (in_array($wanted, self::browserKeys(), true)) {
            return self::key((string) self::browserName($device)) === $wanted;
        }

        // What we detected ("iPadOS", "Samsung", "Pixel 9") answers first...
        $detected = array_map(self::key(...), array_filter([
            (string) self::platformName($device), $device->os->name, $device->browser->name, $device->brand, $device->model,
        ]));

        if (in_array($wanted, $detected, true)) {
            return true;
        }

        // ...then Mobile Detect's and jenssegers/agent's rules, as before.
        foreach (static::getRules() as $name => $regex) {
            if (self::key($name) === $wanted) {
                return $this->match(implode('|', (array) $regex), $userAgent);
            }
        }

        return false;
    }

    /** Test the User-Agent against a regular expression (without delimiters). */
    public function match(string|false|null $regex, ?string $userAgent = null): bool
    {
        if (! is_string($regex)) {
            return false;
        }

        $matched = (bool) preg_match('#'.$regex.'#is', $userAgent ?? (string) $this->userAgent, $matches);

        if ($matched) {
            $this->matchingRegex = $regex;
            $this->matchesArray = $matches;
        }

        return $matched;
    }

    public function getMatchingRegex(): ?string
    {
        return $this->matchingRegex;
    }

    /** @return array<int|string, string>|null */
    public function getMatchesArray(): ?array
    {
        return $this->matchesArray;
    }

    /**
     * Magic is-methods: isIphone(), isAndroidOS(), isChrome()...
     *
     * @param  array<int, mixed>  $arguments
     */
    public function __call(string $name, array $arguments): bool
    {
        if (! str_starts_with($name, 'is')) {
            throw UnknownMethod::named($name);
        }

        return $this->is(substr($name, 2));
    }

    /**
     * A stand-in for the Jaybizzle\CrawlerDetect instance jenssegers/agent
     * returned: isCrawler() and getMatches(), over this package's bot list.
     */
    public function getCrawlerDetect(): CrawlerDetect
    {
        return new CrawlerDetect((string) $this->userAgent);
    }

    /** The version of Mobile Detect underneath ("4.11.0"), as Mobile Detect's getScriptVersion() gave its own. */
    public function getScriptVersion(): string
    {
        return (new MobileDetect(null, ['autoInitOfHttpHeaders' => false]))->getVersion();
    }

    /**
     * The $_SERVER names the User-Agent is read from, in order.
     *
     * @return list<string>
     */
    public function getUaHttpHeaders(): array
    {
        return self::USER_AGENT_HEADERS;
    }

    /**
     * The headers that alone mark a request as mobile, by Mobile Detect's list.
     *
     * @return array<string, mixed>
     */
    public function getMobileHeaders(): array
    {
        return (new MobileDetect(null, ['autoInitOfHttpHeaders' => false]))->getMobileHeaders();
    }

    /** Whether the headers alone (X-Wap-Profile, an operator's header...) say mobile, as in Mobile Detect. */
    public function checkHttpHeadersForMobile(): bool
    {
        $detect = new MobileDetect(null, ['autoInitOfHttpHeaders' => false]);
        $detect->setHttpHeaders($this->httpHeaders);

        return $detect->checkHttpHeadersForMobile();
    }

    /**
     * Amazon CloudFront's CloudFront-Is-*-Viewer headers, if any.
     *
     * @return array<string, string>
     */
    public function getCfHeaders(): array
    {
        return array_filter($this->httpHeaders, fn (string $name): bool => str_starts_with($name, 'HTTP_CLOUDFRONT_IS_'), ARRAY_FILTER_USE_KEY);
    }

    /** "10_15_7" → 10.157, as version(..., VERSION_TYPE_FLOAT) gives. */
    public function prepareVersionNo(string $version): float
    {
        return (float) $this->formatVersion($version, self::VERSION_TYPE_FLOAT);
    }

    /**
     * jenssegers/agent's name for getRules().
     *
     * @return array<string, string|list<string>>
     */
    public static function getDetectionRulesExtended(): array
    {
        return static::getRules();
    }

    /** @return array<string, string|list<string>> */
    public static function getBrowsers(): array
    {
        return static::mergeRules(static::$additionalBrowsers, MobileDetect::getBrowsers());
    }

    /** @return array<string, string|list<string>> */
    public static function getOperatingSystems(): array
    {
        return static::mergeRules(MobileDetect::getOperatingSystems(), static::$additionalOperatingSystems);
    }

    /** @return array<string, string|list<string>> */
    public static function getPlatforms(): array
    {
        return static::getOperatingSystems();
    }

    /** @return array<string, string> */
    public static function getDesktopDevices(): array
    {
        return static::$desktopDevices;
    }

    /** @return array<string, string|list<string>> */
    public static function getPhoneDevices(): array
    {
        return MobileDetect::getPhoneDevices();
    }

    /** @return array<string, string|list<string>> */
    public static function getTabletDevices(): array
    {
        return MobileDetect::getTabletDevices();
    }

    /** @return array<string, string|list<string>> */
    public static function getProperties(): array
    {
        return static::mergeRules(static::$additionalProperties, MobileDetect::getProperties());
    }

    /**
     * Every rule is() and the magic methods can check.
     *
     * @return array<string, string|list<string>>
     */
    public static function getRules(): array
    {
        static $rules = [];

        return $rules[static::class] ??= static::mergeRules(
            static::getDesktopDevices(),
            static::getPhoneDevices(),
            static::getTabletDevices(),
            MobileDetect::getOperatingSystems(),
            static::$additionalOperatingSystems,
            MobileDetect::getBrowsers(),
            static::$additionalBrowsers,
            ['WebKit' => '(webkit)[ /]([\w.]+)', 'DesktopMode' => 'WPDesktop'],
        );
    }

    /**
     * @param  array<array-key, mixed>  ...$all
     * @return array<string, string|list<string>>
     */
    protected static function mergeRules(array ...$all): array
    {
        $merged = [];

        foreach ($all as $rules) {
            foreach ($rules as $key => $value) {
                $key = (string) $key;
                $values = array_values(array_filter((array) $value, 'is_string'));

                if ($values === []) {
                    continue;
                }

                if (! isset($merged[$key])) {
                    $merged[$key] = is_array($value) ? $values : $values[0];
                } elseif (is_array($merged[$key])) {
                    $merged[$key] = [...$merged[$key], ...$values];
                } else {
                    $merged[$key] .= '|'.implode('|', $values);
                }
            }
        }

        return $merged;
    }

    /**
     * @param  array<string, string|list<string>>  $rules
     */
    protected function findDetectionRulesAgainstUA(array $rules, ?string $userAgent = null): string|false
    {
        foreach ($rules as $key => $regex) {
            if ($this->match(implode('|', (array) $regex), $userAgent)) {
                return $key;
            }
        }

        return false;
    }

    /**
     * @param  array<array-key, mixed>|null  $httpHeaders
     */
    private function deviceFor(?string $userAgent, ?array $httpHeaders = null): Device
    {
        return $this->subject($userAgent, $httpHeaders)[0];
    }

    /**
     * The device to answer for and its User-Agent: this agent's, or the
     * one given, read with the headers given (and then their User-Agent).
     *
     * @param  array<array-key, mixed>|null  $httpHeaders
     * @return array{0: Device, 1: string}
     */
    private function subject(?string $userAgent, ?array $httpHeaders): array
    {
        if ($httpHeaders !== null && $httpHeaders !== []) {
            // Given together, the headers (and their Client Hints) belong to that User-Agent.
            $other = new static($userAgent === null ? $httpHeaders : ['HTTP_USER_AGENT' => $userAgent] + $httpHeaders);

            return [$other->toDevice(), (string) $other->getUserAgent()];
        }

        return $userAgent === null
            ? [$this->toDevice(), (string) $this->userAgent]
            : [$this->detect($userAgent), $userAgent];
    }

    /** As in jenssegers/agent, an empty or unrecognised User-Agent counts as a desktop. */
    private static function desktop(Device $device): bool
    {
        return $device->type === DeviceType::Desktop || $device->type === DeviceType::Unknown;
    }

    private static function browserName(Device $device): string|false
    {
        $name = $device->browser->name;

        return $name === null ? false : (self::BROWSER_NAMES[$name] ?? $name);
    }

    private static function platformName(Device $device): string|false
    {
        $name = $device->os->name;

        return $name === null ? false : (self::PLATFORM_NAMES[$name] ?? $name);
    }

    private function detect(string $userAgent): Device
    {
        $headers = $this->httpHeaders;

        // Client Hints describe the browser that sent the headers: ignore
        // them when asked about some other User-Agent. The headers' own may
        // be several joined (a proxy's X-Original-User-Agent, Opera Mini's
        // phone header), and is still theirs.
        $own = [$this->getHttpHeader('HTTP_USER_AGENT') ?? '', $this->userAgentFromHeaders()];
        if (! in_array($userAgent, $own, true)) {
            $headers = array_filter($headers, fn (string $name) => ! str_contains(strtoupper($name), 'SEC_CH_UA'), ARRAY_FILTER_USE_KEY);
        }

        return self::detector()->fromUserAgent($userAgent, $headers);
    }

    /** The User-Agent the headers give, joined from every header Mobile Detect reads it from. */
    private function userAgentFromHeaders(): string
    {
        $userAgent = '';
        foreach (self::USER_AGENT_HEADERS as $header) {
            if (($value = $this->getHttpHeader($header) ?? '') !== '') {
                $userAgent .= $value.' ';
            }
        }

        return trim($userAgent);
    }

    private function formatVersion(string $version, string $type): string|float
    {
        if ($type !== self::VERSION_TYPE_FLOAT) {
            return $version;
        }

        $parts = explode('.', str_replace(['_', ' ', '/'], '.', $version), 2);

        return (float) ($parts[0].(isset($parts[1]) ? '.'.str_replace('.', '', $parts[1]) : ''));
    }

    private static function detector(): Detector
    {
        $container = Container::getInstance();

        if ($container->bound(Detector::class)) {
            $detector = $container->make(Detector::class);

            if ($detector instanceof Detector) {
                return $detector;
            }
        }

        return self::$fallbackDetector ??= new Detector;
    }

    /** @return list<string> */
    private static function browserKeys(): array
    {
        static $keys = null;

        return $keys ??= array_values(array_unique(array_map(
            fn (array $rule) => self::key(self::BROWSER_NAMES[$rule[0]] ?? $rule[0]),
            Browsers::rules(),
        )));
    }

    private static function key(string $name): string
    {
        return strtolower(str_replace(' ', '', $name));
    }

    /**
     * A request's headers the way $_SERVER holds them.
     *
     * @return array<string, string>
     */
    private static function serverHeaders(Request $request): array
    {
        $headers = [];

        foreach ($request->headers->all() as $name => $values) {
            $value = is_array($values) ? reset($values) : $values;

            if (is_string($value)) {
                $headers['HTTP_'.strtoupper(str_replace('-', '_', $name))] = $value;
            }
        }

        return $headers;
    }
}
