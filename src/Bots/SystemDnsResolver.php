<?php

declare(strict_types=1);

namespace Ruvelo\Device\Bots;

/**
 * DNS through PHP's own resolver (the system's). Lookups block, which is why
 * DNS verification is off unless you turn it on, and results are cached.
 *
 * PHP gives these calls no timeout: they wait as long as the system resolver
 * does (resolv.conf's "timeout" and "attempts", 5 seconds and 2 tries with
 * glibc's defaults). Shorten those, or bind a DnsResolver of your own.
 */
final class SystemDnsResolver implements DnsResolver
{
    public function reverse(string $ip): ?string
    {
        $host = @gethostbyaddr($ip);

        // gethostbyaddr() returns the IP itself when there is no PTR record.
        if (! is_string($host) || $host === '' || $host === $ip || IpRange::pack($host) !== null) {
            return null;
        }

        return rtrim(strtolower($host), '.');
    }

    public function forward(string $hostname): array
    {
        $addresses = [];

        $records = @dns_get_record($hostname, DNS_A | DNS_AAAA);
        foreach (is_array($records) ? $records : [] as $record) {
            $ip = $record['ip'] ?? $record['ipv6'] ?? null;
            if (is_string($ip)) {
                $addresses[] = $ip;
            }
        }

        return array_values(array_unique($addresses));
    }
}
