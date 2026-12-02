<?php

declare(strict_types=1);

namespace Ruvelo\Device\Bots;

use UnexpectedValueException;

/**
 * Reads the IP range files operators publish. Every prefix is validated, so a
 * changed or broken file can't put garbage in the store.
 */
final class RangeParser
{
    /**
     * @param  'json'|'html'|'sail'  $format
     * @return list<string> CIDRs
     *
     * @throws UnexpectedValueException When the file holds no usable prefix
     */
    public static function parse(string $body, string $format, ?string $service = null): array
    {
        $prefixes = match ($format) {
            'json' => self::fromJson($body),
            'html' => self::fromHtml($body),
            'sail' => self::fromSail($body, $service),
        };

        $valid = [];
        foreach ($prefixes as $prefix) {
            $range = IpRange::parse($prefix);
            if ($range !== null) {
                $valid[] = (inet_ntop($range[0]) ?: $prefix).'/'.$range[1];
            }
        }

        $valid = array_values(array_unique($valid));
        if ($valid === []) {
            throw new UnexpectedValueException('No IP prefix found.');
        }

        return $valid;
    }

    /**
     * {"prefixes": [{"ipv4Prefix": "1.2.3.0/24"}, {"ipv6Prefix": "..."}]}, the
     * shape Google, Bing, OpenAI, Apple and others share. Amazon writes
     * "ip_prefix" / "ipv6_prefix", as AWS does.
     *
     * @return list<string>
     */
    private static function fromJson(string $body): array
    {
        $data = json_decode($body, true);
        $entries = is_array($data) && is_array($data['prefixes'] ?? null) ? $data['prefixes'] : [];

        $prefixes = [];
        foreach ($entries as $entry) {
            if (! is_array($entry)) {
                continue;
            }
            foreach (['ipv4Prefix', 'ipv6Prefix', 'ip_prefix', 'ipv6_prefix'] as $key) {
                if (is_string($entry[$key] ?? null)) {
                    $prefixes[] = $entry[$key];
                }
            }
        }

        return $prefixes;
    }

    /**
     * The same JSON, printed in <pre> blocks of a documentation page. Only
     * those blocks are read: the rest of the page may hold other addresses
     * (Amazon's echoes the visitor's own IP in a script).
     *
     * @return list<string>
     */
    private static function fromHtml(string $body): array
    {
        preg_match_all('~<pre\b[^>]*>(.*?)</pre>~is', $body, $blocks);

        $prefixes = [];
        foreach ($blocks[1] as $block) {
            $text = html_entity_decode(strip_tags($block), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $prefixes = [...$prefixes, ...self::fromJson($text)];
        }

        return $prefixes;
    }

    /**
     * The TOML file of draft-kelley-webbotauth-sail (claude.com/.well-known/sail):
     * [[prefix_sets]] with ipv4_prefixes / ipv6_prefixes, and [[services]]
     * naming the prefix sets they use. Only the small subset those files use
     * is read.
     *
     * @return list<string>
     */
    private static function fromSail(string $body, ?string $service): array
    {
        // Drop comments, then join multi-line arrays onto one line.
        $body = preg_replace('~#[^\n"]*$~m', '', $body) ?? '';
        $body = preg_replace_callback('~\[\s*("[^\]]*)\]~s', fn (array $m): string => '['.preg_replace('~\s+~', ' ', $m[1]).']', $body) ?? '';

        $tables = [];
        $values = [];
        foreach (preg_split('~\R~', $body) ?: [] as $line) {
            $line = trim($line);
            if (preg_match('~^\[\[\s*([\w-]+)\s*\]\]$~', $line, $m)) {
                $tables[] = $m[1];
                $values[] = [];
            } elseif ($tables !== [] && preg_match('~^([\w-]+)\s*=\s*(.+)$~', $line, $m)) {
                $value = trim($m[2]);
                if (str_starts_with($value, '[')) {
                    preg_match_all('~"([^"]*)"~', $value, $items);
                    $values[count($values) - 1][$m[1]] = $items[1];
                } elseif (preg_match('~^"([^"]*)"$~', $value, $string)) {
                    $values[count($values) - 1][$m[1]] = $string[1];
                }
            }
        }

        $sets = [];
        $services = [];
        foreach ($tables as $index => $table) {
            $entry = $values[$index] ?? [];
            $name = $entry['name'] ?? null;
            if (! is_string($name)) {
                continue;
            }
            if ($table === 'prefix_sets') {
                $sets[$name] = [...(array) ($entry['ipv4_prefixes'] ?? []), ...(array) ($entry['ipv6_prefixes'] ?? [])];
            } elseif ($table === 'services') {
                $services[$name] = (array) ($entry['prefix_sets'] ?? []);
            }
        }

        $prefixes = [];
        foreach ($services as $name => $setNames) {
            if ($service !== null && strcasecmp($name, $service) !== 0) {
                continue;
            }
            foreach ($setNames as $setName) {
                $prefixes = [...$prefixes, ...($sets[$setName] ?? [])];
            }
        }

        return $prefixes;
    }
}
