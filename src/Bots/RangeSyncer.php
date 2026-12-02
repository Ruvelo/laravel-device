<?php

declare(strict_types=1);

namespace Ruvelo\Device\Bots;

use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Downloads the operators' IP range files into the RangeStore. A source that
 * fails keeps its previous ranges, so one operator's outage never empties
 * what you had.
 */
final class RangeSyncer
{
    public function __construct(
        private readonly RangeStore $store,
        private readonly int $timeout = 15,
    ) {}

    /**
     * @param  list<string>|null  $only  Source ids, operator names or bot names; all sources when null
     * @return list<array{source: string, operator: string, url: string, ok: bool, count: int, error: string|null}>
     */
    public function sync(?array $only = null): array
    {
        $report = [];
        $fetched = [];

        foreach (self::select($only) as $id => $source) {
            $row = ['source' => $id, 'operator' => $source['operator'], 'url' => $source['url'], 'ok' => false, 'count' => 0, 'error' => null];

            try {
                $response = Http::timeout($this->timeout)
                    ->withUserAgent('ruvelo/laravel-device (+https://github.com/Ruvelo/laravel-device)')
                    ->accept($source['format'] === 'html' ? 'text/html' : '*/*')
                    ->get($source['url']);

                if (! $response->successful()) {
                    throw new \RuntimeException('HTTP '.$response->status());
                }

                $prefixes = RangeParser::parse($response->body(), $source['format'], $source['service'] ?? null);

                $fetched[$id] = ['url' => $source['url'], 'fetched_at' => gmdate('Y-m-d\TH:i:s\Z'), 'prefixes' => $prefixes];
                $row['ok'] = true;
                $row['count'] = count($prefixes);
            } catch (Throwable $e) {
                $row['error'] = $e->getMessage();
            }

            $report[] = $row;
        }

        if ($fetched !== []) {
            $this->store->put($fetched);
        }

        return $report;
    }

    /**
     * @param  list<string>|null  $only
     * @return array<string, array{operator: string, url: string, format: 'json'|'html'|'sail', docs: string, service?: string}>
     */
    public static function select(?array $only): array
    {
        if ($only === null || $only === []) {
            return Operators::SOURCES;
        }

        $wanted = array_map('strtolower', $only);
        $ids = [];

        foreach (Operators::SOURCES as $id => $source) {
            if (in_array(strtolower($id), $wanted, true) || in_array(strtolower($source['operator']), $wanted, true)) {
                $ids[$id] = true;
            }
        }
        foreach (Operators::BOTS as $bot => $method) {
            if (in_array(strtolower($bot), $wanted, true)) {
                foreach ($method['sources'] as $id) {
                    $ids[$id] = true;
                }
            }
        }

        return array_intersect_key(Operators::SOURCES, $ids);
    }
}
