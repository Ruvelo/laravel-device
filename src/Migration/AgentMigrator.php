<?php

declare(strict_types=1);

namespace Ruvelo\Device\Migration;

use FilesystemIterator;
use RecursiveCallbackFilterIterator;
use RecursiveDirectoryIterator;
use RecursiveIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * Moves an app from jenssegers/agent to this package: rewrites the class
 * names in PHP and Blade files, drops the old service provider from provider
 * lists, and points out the calls whose answers changed on purpose and the
 * classes that came with jenssegers/agent's own dependencies.
 *
 * Plain PHP, without booting Laravel: jenssegers/agent and this package can't
 * be installed together (Mobile Detect 2 against 4), so the app may not boot
 * until its references to the old provider are gone.
 *
 * @internal
 */
final class AgentMigrator
{
    /** Directory names skipped wherever they are. */
    private const SKIP_NAMES = ['.git', 'vendor', 'node_modules', '.idea', '.vscode', '.phpunit.cache'];

    /** Paths, from the project root, skipped too. */
    private const SKIP_PATHS = ['storage', 'bootstrap/cache', 'public/build', 'public/vendor'];

    private const MAX_FILE_SIZE = 2_000_000;

    /** Jenssegers\Agent\Agent, \Facades\Agent and \AgentServiceProvider, with one or two backslashes (in strings). */
    private const CLASS_NAME = '#Jenssegers(\\\\{1,2})Agent\1(Facades\1Agent|AgentServiceProvider|Agent)\b#i';

    /** A provider list entry on a line of its own, in config/app.php or bootstrap/providers.php. */
    private const PROVIDER_LINE = '#^[ \t]*[\'"]?\\\\?Jenssegers(\\\\{1,2})Agent\1AgentServiceProvider(?:::class|[\'"])[ \t]*,?[ \t]*(?://[^\r\n]*)?\R#mi';

    /** What's left once the known names are rewritten, such as grouped imports. */
    private const LEFTOVER = '#Jenssegers\\\\{1,2}Agent\b#i';

    /** Files worth checking for the calls whose answers changed. */
    private const USES_AGENT = '#Ruvelo\\\\{1,2}Device\\\\{1,2}(?:Facades\\\\{1,2})?Agent\b|(?<![\w\\\\$])Agent::|app\(\s*[\'"]agent[\'"]\s*\)#';

    /** @var array<string, string> Method => what changed. */
    private const CHANGED_ANSWERS = [
        'isDesktop' => 'isDesktop() is false on TVs, consoles and watches now.',
        'deviceType' => 'deviceType() answers "other" for TVs, consoles and watches, which used to be "desktop".',
        'browser' => 'browser() names Samsung Internet, Brave, Yandex Browser, DuckDuckGo, Tizen Browser (Samsung TVs) and in-app browsers (Instagram, Facebook, Threads, TikTok, X as "Twitter", Pinterest, the Google app...), which used to be "Chrome" or "Safari".',
        'robot' => 'robot() names come from this package\'s bot list, not crawler-detect\'s: check the names you compare it to.',
        'getCrawlerDetect' => 'getCrawlerDetect() returns a stand-in with only isCrawler() and getMatches(), over this package\'s bot list, not Jaybizzle\\CrawlerDetect. For its other methods, require jaybizzle/crawler-detect yourself.',
    ];

    /** @var array<string, string> Mobile Detect 2 methods the Agent doesn't have => what to use. */
    private const MISSING_METHODS = [
        'mobileGrade' => 'mobileGrade() doesn\'t exist any more: its A/B/C grades describe 2012 browsers. Use $device->browser->atLeast() for what you need.',
        'setDetectionType' => 'setDetectionType() doesn\'t exist any more: isMobile() always means phones and tablets. Use is(\'tv\'), is(\'console\') or $device->type for the rest.',
        'getUserAgents' => 'getUserAgents() doesn\'t exist any more: use Agent::getBrowsers().',
        'getUtilities' => 'getUtilities() doesn\'t exist any more: use $device->isBot, isTv() or isConsole().',
        'getMobileDetectionRules' => 'getMobileDetectionRules() doesn\'t exist any more: use Agent::getRules().',
        'getMobileDetectionRulesExtended' => 'getMobileDetectionRulesExtended() doesn\'t exist any more: use Agent::getRules().',
        'setCfHeaders' => 'setCfHeaders() doesn\'t exist any more: pass the CloudFront-Is-*-Viewer headers to setHttpHeaders().',
    ];

    private const NO_RULE = '%s answers for the device type now; jenssegers/agent had no rule by that name, so it always said false.';

    /**
     * is() keys, lower case, whose answers changed, and what changed (%s is
     * the call). Measured against jenssegers/agent 2.6.4: the keys left out,
     * such as Edge, Firefox, iOS, iPhone or console, answer as they did.
     *
     * @var array<string, string>
     */
    private const CHANGED_KEYS = [
        'chrome' => '%s is false on Edge, Opera, Samsung Internet and Brave now; jenssegers/agent said true.',
        'safari' => '%s is false on Chrome and other browsers that mention Safari in their User-Agent now.',
        'mozilla' => '%s is true only for a browser named Mozilla now; jenssegers/agent said true for almost every User-Agent.',
        'desktop' => self::NO_RULE,
        'mobile' => self::NO_RULE,
        'tablet' => self::NO_RULE,
        'phone' => self::NO_RULE,
        'robot' => self::NO_RULE,
        'wearable' => self::NO_RULE,
        'bot' => '%s is true for more bots now (GPTBot, Applebot, DuckDuckBot...), from this package\'s bot list.',
        'tv' => '%s is true for more TVs now (Samsung, LG, Fire TV, Android TV); jenssegers/agent only knew HbbTV and Sony\'s.',
        'watch' => '%s answers for Wear OS and Galaxy Watch now; jenssegers/agent only knew the 2013 Galaxy Gear.',
    ];

    /** jenssegers/agent's own is-methods: isMobile() and the like were never is('mobile'). */
    private const REAL_IS_METHODS = ['desktop', 'mobile', 'tablet', 'phone', 'robot'];

    /** is('Chrome'): the quote, then the key. */
    private const IS_CALL = '#(?:->|::)\s*is\s*\(\s*([\'"])([\w ]+)\1\s*[,)]#';

    /** The magic isChrome(), isTv()...: what follows "is". */
    private const MAGIC_IS_CALL = '#(?:->|::)\s*is([A-Za-z]+)\s*\(#';

    /**
     * @param  string  $basePath  The project's root: where composer.json is
     * @param  list<string>  $paths  Files or directories to scan, from the root or absolute; empty for the whole project
     */
    public function __construct(
        private readonly string $basePath,
        private readonly array $paths = [],
    ) {}

    public function plan(): Plan
    {
        $changes = [];
        $findings = [];
        $composer = $this->composerRequirements();

        foreach ($this->files() as $path) {
            $original = @file_get_contents($path);

            if (! is_string($original)) {
                continue;
            }

            $relative = $this->relative($path);
            [$updated, $references, $providers] = self::rewrite($original);

            if ($updated !== $original) {
                $changes[] = new FileChange($relative, $path, $original, $updated, $references, $providers);
            }

            $mentionedJenssegers = $references > 0 || $providers > 0;
            array_push($findings, ...self::inspect($relative, $updated, $mentionedJenssegers, $composer));
        }

        return new Plan($changes, $findings);
    }

    public function apply(Plan $plan): void
    {
        foreach ($plan->changes as $change) {
            if (file_put_contents($change->absolutePath, $change->updated, LOCK_EX) === false) {
                throw new \RuntimeException("Couldn't write {$change->path}.");
            }
        }
    }

    /**
     * @return array{string, int, int} The new contents, class names rewritten, provider entries removed
     */
    public static function rewrite(string $contents): array
    {
        $providers = 0;
        $contents = (string) preg_replace(self::PROVIDER_LINE, '', $contents, -1, $providers);

        $references = 0;
        $contents = (string) preg_replace_callback(self::CLASS_NAME, function (array $match): string {
            $separator = $match[1];
            $name = match (strtolower(str_replace('\\', '/', $match[2]))) {
                'facades//agent', 'facades/agent' => ['Facades', 'Agent'],
                'agentserviceprovider' => ['DeviceServiceProvider'],
                default => ['Agent'],
            };

            return implode($separator, ['Ruvelo', 'Device', ...$name]);
        }, $contents, -1, $references);

        if ($references > 0) {
            $contents = self::removeDuplicateImports($contents);
        }

        return [$contents, $references, $providers];
    }

    /**
     * A file importing both the old and the new class would now import the
     * same one twice, which PHP refuses.
     */
    private static function removeDuplicateImports(string $contents): string
    {
        $seen = [];

        return (string) preg_replace_callback(
            '#^[ \t]*use[ \t]+\\\\?(Ruvelo\\\\Device\\\\(?:Facades\\\\)?Agent)(?:[ \t]+as[ \t]+(\w+))?[ \t]*;[ \t]*(\R|$)#mi',
            function (array $match) use (&$seen): string {
                // The alias group is always there, empty when there's no alias, as a group follows it.
                $key = strtolower($match[1].' as '.($match[2] !== '' ? $match[2] : 'Agent'));

                if (isset($seen[$key])) {
                    return '';
                }

                $seen[$key] = true;

                return $match[0];
            },
            $contents,
        );
    }

    /**
     * @param  array<string, true>  $composer  Packages the project requires itself
     * @return list<Finding>
     */
    private static function inspect(string $path, string $contents, bool $mentionedJenssegers, array $composer): array
    {
        $findings = [];
        $lines = preg_split('/\R/', $contents) ?: [];

        foreach ($lines as $index => $line) {
            if (preg_match(self::LEFTOVER, $line)) {
                $findings[] = new Finding($path, $index + 1, 'Still mentions Jenssegers\Agent: change this one by hand.', Finding::MANUAL);
            }

            if (! isset($composer['jaybizzle/crawler-detect']) && preg_match('#Jaybizzle\\\\{1,2}CrawlerDetect\b#', $line)) {
                $findings[] = new Finding($path, $index + 1, 'jaybizzle/crawler-detect came with jenssegers/agent. Require it yourself (composer require jaybizzle/crawler-detect), or use $request->device()->isBot.', Finding::DEPENDENCY);
            }

            if (preg_match('#(?<!\w)Mobile_Detect\b#', $line)) {
                $findings[] = new Finding($path, $index + 1, 'Mobile_Detect is Mobile Detect 2, which came with jenssegers/agent. This package brings Mobile Detect 4: use Detection\MobileDetect, or $request->device().', Finding::DEPENDENCY);
            }
        }

        if (! $mentionedJenssegers && ! preg_match(self::USES_AGENT, $contents)) {
            return $findings;
        }

        foreach ($lines as $index => $line) {
            foreach (self::CHANGED_ANSWERS as $method => $message) {
                if (preg_match('#(?:->|::)\s*'.$method.'\s*\(#', $line)) {
                    $findings[] = new Finding($path, $index + 1, $message, Finding::BEHAVIOUR);
                }
            }

            foreach (self::MISSING_METHODS as $method => $message) {
                if (preg_match('#(?:->|::)\s*'.$method.'\s*\(#', $line)) {
                    $findings[] = new Finding($path, $index + 1, $message, Finding::MANUAL);
                }
            }

            foreach (self::changedIsCalls($line) as $message) {
                $findings[] = new Finding($path, $index + 1, $message, Finding::BEHAVIOUR);
            }
        }

        return $findings;
    }

    /**
     * What changed for each is('...') and magic is-method on this line, in
     * the order they're written.
     *
     * @return list<string>
     */
    private static function changedIsCalls(string $line): array
    {
        $calls = [];

        preg_match_all(self::IS_CALL, $line, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
        foreach ($matches as $match) {
            $key = strtolower(trim($match[2][0]));

            if (isset(self::CHANGED_KEYS[$key])) {
                $quote = $match[1][0];
                $calls[$match[0][1]] = sprintf(self::CHANGED_KEYS[$key], "is({$quote}".trim($match[2][0])."{$quote})");
            }
        }

        preg_match_all(self::MAGIC_IS_CALL, $line, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
        foreach ($matches as $match) {
            $key = strtolower($match[1][0]);

            if (isset(self::CHANGED_KEYS[$key]) && ! in_array($key, self::REAL_IS_METHODS, true)) {
                $calls[$match[0][1]] = sprintf(self::CHANGED_KEYS[$key], "is{$match[1][0]}()");
            }
        }

        ksort($calls);

        return array_values($calls);
    }

    /** @return iterable<string> */
    private function files(): iterable
    {
        $roots = $this->paths === [] ? [$this->basePath] : array_map($this->absolute(...), $this->paths);

        foreach (array_unique($roots) as $root) {
            if (is_file($root)) {
                yield $root;

                continue;
            }

            if (! is_dir($root)) {
                continue;
            }

            $directory = new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS | FilesystemIterator::CURRENT_AS_FILEINFO);
            $filter = new RecursiveCallbackFilterIterator(
                $directory,
                fn (SplFileInfo $file, string $key, RecursiveIterator $iterator): bool => $iterator->hasChildren()
                    ? ! $this->skipped($file)
                    : str_ends_with($file->getFilename(), '.php') && $file->getSize() <= self::MAX_FILE_SIZE,
            );

            $found = [];
            foreach (new RecursiveIteratorIterator($filter) as $file) {
                if ($file instanceof SplFileInfo && ! $file->isLink()) {
                    $found[] = $file->getPathname();
                }
            }

            sort($found);

            yield from $found;
        }
    }

    private function skipped(SplFileInfo $directory): bool
    {
        if (in_array($directory->getFilename(), self::SKIP_NAMES, true) || $directory->isLink()) {
            return true;
        }

        return in_array($this->relative($directory->getPathname()), self::SKIP_PATHS, true);
    }

    /** @return array<string, true> */
    private function composerRequirements(): array
    {
        $json = @file_get_contents($this->basePath.'/composer.json');
        $data = is_string($json) ? json_decode($json, true) : null;

        if (! is_array($data)) {
            return [];
        }

        $packages = [];
        foreach (['require', 'require-dev'] as $section) {
            foreach (array_keys(is_array($data[$section] ?? null) ? $data[$section] : []) as $name) {
                $packages[strtolower((string) $name)] = true;
            }
        }

        return $packages;
    }

    private function absolute(string $path): string
    {
        $path = rtrim($path, '/\\');

        return str_starts_with($path, '/') || preg_match('#^[A-Za-z]:[\\\\/]#', $path) ? $path : $this->basePath.'/'.$path;
    }

    private function relative(string $path): string
    {
        $base = rtrim($this->basePath, '/\\').'/';
        $path = str_replace('\\', '/', $path);
        $base = str_replace('\\', '/', $base);

        return str_starts_with($path, $base) ? substr($path, strlen($base)) : $path;
    }
}
