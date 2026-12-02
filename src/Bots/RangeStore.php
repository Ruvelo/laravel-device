<?php

declare(strict_types=1);

namespace Ruvelo\Device\Bots;

/**
 * The synced IP ranges, kept in one PHP file so reading them costs an opcache
 * hit. Written atomically by device:sync-bot-ranges; read by BotVerifier.
 *
 * @phpstan-type SourceData array{url: string, fetched_at: string, prefixes: list<string>}
 */
final class RangeStore
{
    /** @var array<string, SourceData>|null */
    private ?array $sources = null;

    /** @var array<string, array{exact: array<string, string>, ranges: list<array{0: string, 1: int, 2: string}>}> */
    private array $parsed = [];

    private int $loadedMtime = 0;

    private int $checkedAt = 0;

    public function __construct(public readonly string $path) {}

    /** @return array<string, SourceData> */
    public function all(): array
    {
        // Long-running workers (Octane, queues) pick up a new sync within a minute.
        if ($this->sources !== null && time() - $this->checkedAt < 60) {
            return $this->sources;
        }

        $this->checkedAt = time();
        clearstatcache(true, $this->path);
        $mtime = is_file($this->path) ? (int) filemtime($this->path) : 0;

        if ($this->sources === null || $mtime !== $this->loadedMtime) {
            $this->sources = $this->read();
            $this->parsed = [];
            $this->loadedMtime = $mtime;
        }

        return $this->sources;
    }

    public function has(string $source): bool
    {
        return isset($this->all()[$source]);
    }

    /**
     * The first range of the source that holds the IP, or null.
     */
    public function match(string $source, string $ip): ?string
    {
        $packed = IpRange::pack($ip);
        $data = $this->all()[$source] ?? null;
        if ($packed === null || $data === null) {
            return null;
        }

        if (! isset($this->parsed[$source])) {
            // Single addresses (most of Amazon's and DuckDuckGo's lists) go in a hash.
            $exact = [];
            $ranges = [];
            foreach ($data['prefixes'] as $cidr) {
                if (($range = IpRange::parse($cidr)) === null) {
                    continue;
                }
                if ($range[1] === strlen($range[0]) * 8) {
                    $exact[$range[0]] ??= $cidr;
                } else {
                    $ranges[] = [$range[0], $range[1], $cidr];
                }
            }
            $this->parsed[$source] = ['exact' => $exact, 'ranges' => $ranges];
        }

        if (isset($this->parsed[$source]['exact'][$packed])) {
            return $this->parsed[$source]['exact'][$packed];
        }

        foreach ($this->parsed[$source]['ranges'] as [$network, $bits, $cidr]) {
            if (IpRange::packedContains($network, $bits, $packed)) {
                return $cidr;
            }
        }

        return null;
    }

    /**
     * Replace the stored sources with these (sources not given are kept).
     *
     * @param  array<string, SourceData>  $sources
     */
    public function put(array $sources): void
    {
        $all = [...$this->read(), ...$sources];
        ksort($all);

        $dir = dirname($this->path);
        if (! is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $export = "<?php\n\n// Bot IP ranges written by php artisan device:sync-bot-ranges. Do not edit.\n\nreturn ".var_export(['version' => 1, 'sources' => $all], true).";\n";

        $temp = $this->path.'.'.bin2hex(random_bytes(4)).'.tmp';
        if (file_put_contents($temp, $export, LOCK_EX) === false || ! rename($temp, $this->path)) {
            @unlink($temp);
            throw new \RuntimeException("Could not write the bot ranges to {$this->path}.");
        }

        if (function_exists('opcache_invalidate')) {
            @opcache_invalidate($this->path, true);
        }

        $this->sources = null;
        $this->parsed = [];
    }

    /** Forget what was read, so the next call reads the file again. */
    public function flush(): void
    {
        $this->sources = null;
        $this->parsed = [];
    }

    /** @return array<string, SourceData> */
    private function read(): array
    {
        if (! is_file($this->path)) {
            return [];
        }

        $data = (static fn (string $path): mixed => include $path)($this->path);
        $sources = is_array($data) && is_array($data['sources'] ?? null) ? $data['sources'] : [];

        $valid = [];
        foreach ($sources as $id => $source) {
            if (is_string($id) && is_array($source) && is_array($source['prefixes'] ?? null)) {
                $valid[$id] = [
                    'url' => is_string($source['url'] ?? null) ? $source['url'] : '',
                    'fetched_at' => is_string($source['fetched_at'] ?? null) ? $source['fetched_at'] : '',
                    'prefixes' => array_values(array_filter($source['prefixes'], 'is_string')),
                ];
            }
        }

        return $valid;
    }
}
