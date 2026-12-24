<?php

declare(strict_types=1);

namespace Ruvelo\Device\Detection;

use Illuminate\Container\Container;
use JsonException;
use Ruvelo\Device\BotCategory;
use Ruvelo\Device\Detector;
use Ruvelo\Device\Exceptions\InvalidBotList;
use Ruvelo\Device\Testing\UserAgents;
use Throwable;

/**
 * A versioned list of bot rules, in one format for the list built into the
 * package (Bots::builtInRules()) and the one `php artisan device:update`
 * downloads between releases. The built-in list is exported to
 * resources/bots.json (`composer bots`), which is what device:update fetches.
 *
 *     {
 *         "schema": 1,
 *         "version": "2026.12.03",
 *         "rules": [
 *             {"pattern": "ChatGPT-User", "name": "ChatGPT-User", "category": "ai-assistant"},
 *             ...
 *         ]
 *     }
 *
 * The rule in use is the newest of the two lists; a downloaded list never
 * replaces a newer built-in one, so upgrading the package always wins.
 */
final class BotList
{
    /** The file format. A list in another schema is refused rather than misread. */
    public const SCHEMA = 1;

    /** Bump (to the day's date) whenever Bots::builtInRules() changes, then run `composer bots`. */
    public const BUILT_IN_VERSION = '2026.12.24';

    /** Refuse anything bigger: the built-in list is about 25 KB. */
    public const MAX_BYTES = 512 * 1024;

    private const MAX_RULES = 5000;

    /** Rules per compiled regular expression: small enough for PCRE's limits with long patterns. */
    private const CHUNK = 64;

    /**
     * What every usable list must get right, so a truncated or broken file
     * can't turn every visitor into a bot, or every bot into a visitor.
     */
    private const CANARIES = [
        [UserAgents::GOOGLEBOT, BotCategory::Search],
        [UserAgents::GPTBOT, BotCategory::AiCrawler],
        [UserAgents::CHATGPT_USER, BotCategory::AiAssistant],
        [UserAgents::CHROME_WINDOWS, null],
        [UserAgents::IPHONE, null],
        [UserAgents::SAMSUNG_GALAXY, null],
    ];

    /**
     * People a list must never take for bots: browsers, in-app browsers,
     * apps, TVs and consoles, a few of each. Checked on download and again
     * whenever a stored list is loaded.
     */
    private const PEOPLE = [
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0',
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/70.0.3538.102 Safari/537.36 Edge/18.19045',
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 OPR/124.0.0.0',
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 YaBrowser/25.8.0.0 Safari/537.36',
        'Mozilla/5.0 (Windows NT 6.3; Trident/7.0; rv:11.0) like Gecko',
        'Mozilla/5.0 (X11; Linux x86_64; rv:143.0) Gecko/20100101 Firefox/143.0',
        'Mozilla/5.0 (X11; CrOS x86_64 14541.0.0) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36',
        'Mozilla/5.0 (iPhone; CPU iPhone OS 17_7 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.7 Mobile/15E148 Safari/604.1',
        'Mozilla/5.0 (iPhone; CPU iPhone OS 18_6 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/141.0.7390.41 Mobile/15E148 Safari/604.1',
        'Mozilla/5.0 (iPhone; CPU iPhone OS 18_6 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Mobile/15E148 Instagram 400.0.0.37.75 (iPhone15,3; iOS 18_6; en_US; en; scale=3.00; 1290x2796; 789654321)',
        'Mozilla/5.0 (iPhone; CPU iPhone OS 18_6 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Mobile/15E148 [FBAN/FBIOS;FBAV/520.0.0.41.106;FBBV/765432100;FBDV/iPhone15,2;FBMD/iPhone;FBSN/iOS;FBSV/18.6;FBSS/3;FBCR/;FBID/phone;FBLC/en_US;FBOP/80]',
        'Mozilla/5.0 (iPhone; CPU iPhone OS 17_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) GSA/318.0.639535045 Mobile/15E148 Safari/604.1',
        'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Mobile/15E148 [Pinterest/iOS]',
        'Mozilla/5.0 (iPhone; CPU iPhone OS 18_6 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Mobile/15E148',
        'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/141.0.7390.41 Safari/605.1.15',
        'Mozilla/5.0 (Linux; Android 14; SM-X710) AppleWebKit/537.36 (KHTML, like Gecko) SamsungBrowser/27.0 Chrome/125.0.0.0 Safari/537.36',
        'Mozilla/5.0 (Android 15; Mobile; rv:143.0) Gecko/143.0 Firefox/143.0',
        'Mozilla/5.0 (Linux; Android 15; Pixel 9 Build/AP3A.241005.015; wv) AppleWebKit/537.36 (KHTML, like Gecko) Version/4.0 Chrome/141.0.7390.43 Mobile Safari/537.36',
        'Mozilla/5.0 (Linux; U; Android 13; en-us; Redmi Note 12 Build/TKQ1.221114.001) AppleWebKit/537.36 (KHTML, like Gecko) Version/4.0 Chrome/112.0.5615.136 Mobile Safari/537.36 XiaoMi/MiuiBrowser/14.7.0-gn',
        'Mozilla/5.0 (Linux; Android 12; HarmonyOS; NOH-NX9; HMSCore 6.13.0.302) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/114.0.5735.196 HuaweiBrowser/15.0.4.312 Mobile Safari/537.36',
        'Mozilla/5.0 (Linux; U; Android 11; en-US; RMX2185 Build/QP1A.190711.020) AppleWebKit/537.36 (KHTML, like Gecko) Version/4.0 Chrome/100.0.4896.58 UCBrowser/13.4.0.1306 Mobile Safari/537.36',
        'Mozilla/5.0 (Linux; Android 9; KFTRWI) AppleWebKit/537.36 (KHTML, like Gecko) Silk/124.3.2 like Chrome/124.0.6367.219 Safari/537.36',
        'Opera/9.80 (Android; Opera Mini/7.6.40234/191.248; U; en) Presto/2.12.423 Version/12.16',
        'Mozilla/5.0 (Linux; Android 12; SM-G991N Build/SP1A.210812.016; wv) AppleWebKit/537.36 (KHTML, like Gecko) Version/4.0 Chrome/119.0.6045.163 Mobile Safari/537.36 DaumApps/8.1.0 DaumDevice/mobile',
        'Dalvik/2.1.0 (Linux; U; Android 13; SM-A536B Build/TP1A.220624.014)',
        'Mozilla/5.0 (Linux; Android 13; V2227A Build/TP1A.220624.014; wv) AppleWebKit/537.36 (KHTML, like Gecko) Version/4.0 Chrome/107.0.5304.141 Mobile Safari/537.36 XWEB/5235 MMWEBSDK/20230805 MMWEBID/2563 MicroMessenger/8.0.42.2460(0x28002A35) WeChat/arm64 Weixin NetType/WIFI Language/zh_CN ABI/arm64',
        'Mozilla/5.0 (Mobile; Nokia 8110 4G; rv:48.0) Gecko/48.0 Firefox/48.0 KAIOS/2.5',
        'Mozilla/5.0 (SMART-TV; LINUX; Tizen 5.5) AppleWebKit/537.36 (KHTML, like Gecko) 69.0.3497.106/5.5 TV Safari/537.36',
        'Mozilla/5.0 (Web0S; Linux/SmartTV) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/108.0.5359.211 Safari/537.36 WebAppManager',
        'Mozilla/5.0 (PlayStation 5 10.40) AppleWebKit/605.1.15 (KHTML, like Gecko)',
        'Mozilla/5.0 (Nintendo Switch; WifiWebAuthApplet) AppleWebKit/606.4 (KHTML, like Gecko) NF/6.0.1.15.4 NintendoBrowser/5.1.0.20393',
        'Mozilla/5.0 (Linux; Android 11; ROBOT-X1) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Mobile Safari/537.36',
        'Mozilla/5.0 (Linux; Android 11; CUBOT X50) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Mobile Safari/537.36',
    ];

    private static ?string $path = null;

    private static ?self $active = null;

    private static ?string $refusal = null;

    /** @var list<array{0: int, 1: int, 2: array{0: string, 1: string}|null}>|null */
    private ?array $compiled = null;

    /**
     * @param  list<array{0: string, 1: string, 2: BotCategory}>  $rules  [pattern, name, category], in order
     * @param  string  $source  "built-in", or the file it was read from
     * @param  int  $skipped  Rules dropped because this package version doesn't know their category
     */
    public function __construct(
        public readonly string $version,
        public readonly array $rules,
        public readonly string $source = 'built-in',
        public readonly int $skipped = 0,
    ) {}

    public static function builtIn(): self
    {
        return new self(self::BUILT_IN_VERSION, Bots::builtInRules());
    }

    /**
     * The list detection uses: the stored download when it's newer than the
     * built-in list, the built-in list otherwise (or when the file is missing
     * or unreadable). Read once per process.
     */
    public static function active(): self
    {
        if (self::$active !== null) {
            return self::$active;
        }

        $builtIn = self::builtIn();
        $stored = self::stored();

        return self::$active = $stored !== null && $stored->isNewerThan($builtIn) ? $stored : $builtIn;
    }

    /**
     * The downloaded list kept at the configured path, or null when there's
     * none that can be used. A list newer than the built-in one is checked
     * against the same known User-Agents as on download, in case the file
     * changed since: one that fails is refused, with a warning in the log.
     */
    public static function stored(): ?self
    {
        self::$refusal = null;

        if (self::$path === null || ! is_file(self::$path)) {
            return null;
        }

        try {
            $json = @file_get_contents(self::$path);
            if (! is_string($json)) {
                return null;
            }

            $list = self::fromJson($json, self::$path, canaries: false);
            if ($list->isNewerThan(self::builtIn())) {
                $list->checkCanariesOnce($json);
            }

            return $list;
        } catch (InvalidBotList $e) {
            self::refuse($e->getMessage());

            return null;
        } catch (Throwable) {
            return null;
        }
    }

    /** Why the stored list was last refused, or null. */
    public static function refusal(): ?string
    {
        return self::$refusal;
    }

    /** Where the downloaded list is kept; null turns downloaded lists off. */
    public static function usePath(?string $path): void
    {
        self::$path = $path === '' ? null : $path;
        self::flush();
    }

    public static function path(): ?string
    {
        return self::$path;
    }

    /** Forget the list in use, so the next detection reads it again. */
    public static function flush(): void
    {
        self::$active = null;
    }

    /**
     * Parse and validate a list. Rules whose category this package version
     * doesn't know are skipped (and counted) rather than misfiled.
     *
     * @param  bool  $canaries  Also check that well-known User-Agents come out right
     *
     * @throws InvalidBotList
     */
    public static function fromJson(string $json, string $source, bool $canaries = true): self
    {
        if (strlen($json) > self::MAX_BYTES) {
            throw InvalidBotList::because('it is larger than '.(self::MAX_BYTES / 1024).' KB.');
        }

        try {
            $data = json_decode($json, true, 16, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw InvalidBotList::because('it is not valid JSON ('.$e->getMessage().').');
        }

        if (! is_array($data)) {
            throw InvalidBotList::because('it is not a JSON object.');
        }

        return self::fromArray($data, $source, $canaries);
    }

    /**
     * @param  array<array-key, mixed>  $data
     *
     * @throws InvalidBotList
     */
    public static function fromArray(array $data, string $source, bool $canaries = true): self
    {
        if (($data['schema'] ?? null) !== self::SCHEMA) {
            throw InvalidBotList::because('it is in schema '.json_encode($data['schema'] ?? null).', and this version of the package reads schema '.self::SCHEMA.'. Update the package.');
        }

        $version = $data['version'] ?? null;
        if (! is_string($version) || ! preg_match('/^\d{4}\.\d{2}\.\d{2}(?:\.\d{1,3})?$/', $version)) {
            throw InvalidBotList::because('its version is missing or not like "2026.12.03".');
        }

        $raw = $data['rules'] ?? null;
        if (! is_array($raw) || ! array_is_list($raw) || $raw === [] || count($raw) > self::MAX_RULES) {
            throw InvalidBotList::because('"rules" must be a non-empty list of at most '.self::MAX_RULES.' rules.');
        }

        $rules = [];
        $skipped = 0;

        foreach ($raw as $i => $rule) {
            if (! is_array($rule)) {
                throw InvalidBotList::because("rule {$i} is not an object.");
            }

            $pattern = $rule['pattern'] ?? null;
            $name = $rule['name'] ?? null;
            $category = $rule['category'] ?? null;

            if (! is_string($pattern) || $pattern === '' || strlen($pattern) > 255 || ! self::compiles($pattern)) {
                throw InvalidBotList::because("rule {$i} has a missing or invalid pattern.");
            }

            if (! is_string($name) || $name === '' || strlen($name) > 100) {
                throw InvalidBotList::because("rule {$i} has a missing or invalid name.");
            }

            if (! is_string($category)) {
                throw InvalidBotList::because("rule {$i} has no category.");
            }

            $case = BotCategory::tryFrom($category);
            if ($case === null) {
                $skipped++;

                continue;
            }

            $rules[] = [$pattern, $name, $case];
        }

        $list = new self($version, $rules, $source, $skipped);

        if ($canaries) {
            $list->checkCanaries();
        }

        return $list;
    }

    /** @return array{schema: int, version: string, rules: list<array{pattern: string, name: string, category: string}>} */
    public function toArray(): array
    {
        return [
            'schema' => self::SCHEMA,
            'version' => $this->version,
            'rules' => array_map(fn (array $rule): array => [
                'pattern' => $rule[0],
                'name' => $rule[1],
                'category' => $rule[2]->value,
            ], $this->rules),
        ];
    }

    /** The file format: one rule per line, so diffs stay readable. */
    public function toJson(): string
    {
        $flags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR;
        $lines = array_map(fn (array $rule): string => '        '.json_encode($rule, $flags), $this->toArray()['rules']);

        return "{\n"
            .'    "schema": '.self::SCHEMA.",\n"
            .'    "version": '.json_encode($this->version, $flags).",\n"
            ."    \"rules\": [\n"
            .implode(",\n", $lines)."\n"
            ."    ]\n"
            ."}\n";
    }

    public function isNewerThan(self $other): bool
    {
        return version_compare($this->version, $other->version, '>');
    }

    /**
     * The first rule matching a User-Agent, as Bots::match() returns it (without
     * the catch-all for unlisted bots). The token is the text matched, without
     * the "/" before a version: "curl", not "curl/".
     *
     * @return array{name: string, category: BotCategory, token: string}|null
     */
    public function match(string $userAgent): ?array
    {
        $index = $this->find($userAgent, $match);

        if ($index === null) {
            return null;
        }

        [, $name, $category] = $this->rules[$index];

        return ['name' => $name, 'category' => $category, 'token' => rtrim($match[0] ?? '', '/ ')];
    }

    /**
     * The index of the first rule matching a User-Agent, or null.
     *
     * @param  array<int|string, string>|null  $match  Set to that rule's preg_match() matches
     */
    public function find(string $userAgent, ?array &$match = null): ?int
    {
        foreach ($this->compiled() as [$first, $count, $regexes]) {
            $index = null;

            if ($regexes !== null) {
                [$any, $which] = $regexes;
                $matched = preg_match($any, $userAgent);

                if ($matched === 0) {
                    continue;
                }

                // Which rule, in order. PCRE giving up (false) falls back to one rule at a time.
                if ($matched === 1 && preg_match($which, $userAgent, $found) === 1 && isset($found['MARK'])) {
                    $index = $first + (int) $found['MARK'];
                }
            }

            foreach ($index === null ? range($first, $first + $count - 1) : [$index] as $i) {
                if (preg_match('~'.$this->rules[$i][0].'~i', $userAgent, $match)) {
                    return $i;
                }
            }
        }

        $match = null;

        return null;
    }

    /**
     * The rules as a few regular expressions, so a visitor who isn't a bot
     * costs a few preg_match() calls rather than one per rule.
     *
     * Each chunk of rules becomes two: an alternation that says whether any
     * of them matches, and one whose alternatives are lookaheads from the
     * start of the string, tried in order, so the first rule that matches
     * anywhere wins, exactly as one preg_match() per rule would; (*MARK)
     * says which. Patterns that can't share a regex (backreferences, verbs,
     * branch resets) are tried on their own; so is a chunk PCRE refuses.
     *
     * @return list<array{0: int, 1: int, 2: array{0: string, 1: string}|null}> [first rule, rules, the two regexes or null]
     */
    private function compiled(): array
    {
        if ($this->compiled !== null) {
            return $this->compiled;
        }

        /** @var list<list<int>> $groups */
        $groups = [];
        $chunk = [];
        foreach ($this->rules as $index => [$pattern]) {
            $alone = (bool) preg_match('~\\\\(?:[1-9]|g|k)|\(\?(?:P[=>]|\||\d|R|&|[+-]\d)|\(\*~', $pattern);

            if ($alone || count($chunk) === self::CHUNK) {
                if ($chunk !== []) {
                    $groups[] = $chunk;
                }
                $chunk = [];
            }

            if ($alone) {
                $groups[] = [$index];
            } else {
                $chunk[] = $index;
            }
        }
        if ($chunk !== []) {
            $groups[] = $chunk;
        }

        $compiled = [];
        foreach ($groups as $group) {
            $patterns = array_map(fn (int $index): string => $this->rules[$index][0], $group);
            $any = '~'.implode('|', array_map(fn (string $pattern): string => '(?:'.$pattern.')', $patterns)).'~i';
            $which = '~^(?:'.implode('|', array_map(
                fn (string $pattern, int $offset): string => '(?=(?s:.*?)(?:'.$pattern.'))(*MARK:'.$offset.')',
                $patterns,
                array_keys($patterns),
            )).')~i';

            if (count($group) > 1 && @preg_match($any, '') !== false && @preg_match($which, '') !== false) {
                $compiled[] = [$group[0], count($group), [$any, $which]];
            } else {
                // One at a time: a pattern that must be alone, or a chunk PCRE won't compile.
                foreach ($group as $index) {
                    $compiled[] = [$index, 1, null];
                }
            }
        }

        return $this->compiled = $compiled;
    }

    /** @throws InvalidBotList */
    private function checkCanaries(): void
    {
        foreach ([...self::CANARIES, ...array_map(fn (string $userAgent): array => [$userAgent, null], self::PEOPLE)] as [$userAgent, $expected]) {
            $actual = $this->match($userAgent)['category'] ?? null;

            if ($actual !== $expected) {
                throw InvalidBotList::because('it files "'.$userAgent.'" under '.($actual->value ?? 'no bot').' instead of '.($expected->value ?? 'no bot').'.');
            }
        }
    }

    /**
     * The canaries cost about half a millisecond, and under PHP-FPM a stored
     * list is loaded on every request: where there's a cache, a file is only
     * checked once (per content and per rules version).
     *
     * @throws InvalidBotList
     */
    private function checkCanariesOnce(string $json): void
    {
        $key = 'device:bot-list-checked:'.Detector::RULES_VERSION.':'.hash('xxh128', $json);
        $cache = null;

        try {
            $container = Container::getInstance();
            $cache = $container->bound('cache') ? $container->make('cache') : null;

            if ($cache !== null && $cache->get($key) === true) {
                return;
            }
        } catch (Throwable) {
            $cache = null;
        }

        $this->checkCanaries();

        try {
            $cache?->put($key, true, 86400);
        } catch (Throwable) {
            // Checked again next time.
        }
    }

    /**
     * Log it, once a day where there's a cache: under PHP-FPM the list is
     * read on every request.
     */
    private static function refuse(string $reason): void
    {
        self::$refusal = $reason;

        try {
            $container = Container::getInstance();
            if (! $container->bound('log')) {
                return;
            }

            $once = ! $container->bound('cache') || $container->make('cache')->add('device:bot-list-refused:'.hash('xxh128', $reason), true, 86400);
            if ($once) {
                $container->make('log')->warning('ruvelo/laravel-device: not using the stored bot list at '.self::$path.'. '.$reason.' Using the built-in list ('.self::BUILT_IN_VERSION.'); `php artisan device:update --reset` deletes the stored one.');
            }
        } catch (Throwable) {
            // Logging must never break detection.
        }
    }

    /**
     * Patterns are used between ~ delimiters with only the i modifier: one
     * with a bare ~ could end the pattern early and add modifiers of its own.
     */
    private static function compiles(string $pattern): bool
    {
        if (preg_match('/(?<!\\\\)~/', $pattern)) {
            return false;
        }

        return @preg_match('~'.$pattern.'~i', '') !== false;
    }
}
