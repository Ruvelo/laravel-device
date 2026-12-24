<?php

declare(strict_types=1);

namespace Ruvelo\Device\Logs;

use Generator;
use InvalidArgumentException;

/**
 * Reads an access log line by line, so a log of any size takes the same
 * memory. Gzipped logs (.gz) are read as they are.
 */
final class AccessLog
{
    /**
     * nginx's and Apache's "combined": ip - user [time] "request" status bytes "referer" "user-agent".
     * Quotes inside a field are escaped: \" by both, \xHH by nginx.
     */
    private const COMBINED = '~^(\S+) \S+ \S+ \[[^\]]*\] "(?:[^"\\\\]|\\\\.)*" \d{3} \S+ "(?:[^"\\\\]|\\\\.)*" "((?:[^"\\\\]|\\\\.)*)"~';

    public const FORMATS = ['combined', 'user-agents'];

    public function __construct(
        public readonly string $path,
        public readonly string $format = 'combined',
    ) {
        if (! in_array($format, self::FORMATS, true)) {
            throw new InvalidArgumentException("Unknown log format \"{$format}\": use ".implode(' or ', self::FORMATS).'.');
        }
    }

    /**
     * The User-Agent and IP of each request; null for lines that aren't in the format.
     *
     * @return Generator<int, array{ip: string|null, user_agent: string}|null>
     */
    public function requests(): Generator
    {
        $handle = @fopen((str_ends_with($this->path, '.gz') ? 'compress.zlib://' : '').$this->path, 'rb');

        if ($handle === false) {
            throw new InvalidArgumentException("Can't read {$this->path}.");
        }

        try {
            while (($line = fgets($handle)) !== false) {
                $line = rtrim($line, "\r\n");

                if ($line === '') {
                    continue;
                }

                yield $this->parse($line);
            }
        } finally {
            fclose($handle);
        }
    }

    /** @return array{ip: string|null, user_agent: string}|null */
    public function parse(string $line): ?array
    {
        if ($this->format === 'user-agents') {
            return ['ip' => null, 'user_agent' => $line];
        }

        if (! preg_match(self::COMBINED, $line, $match)) {
            return null;
        }

        $userAgent = $match[2] === '-' ? '' : $match[2];

        if (str_contains($userAgent, '\\')) {
            $userAgent = (string) preg_replace_callback(
                '~\\\\(x[0-9a-fA-F]{2}|.)~',
                fn (array $escape): string => strlen($escape[1]) === 3 ? chr((int) hexdec(substr($escape[1], 1))) : $escape[1],
                $userAgent,
            );
        }

        return ['ip' => $match[1], 'user_agent' => $userAgent];
    }
}
