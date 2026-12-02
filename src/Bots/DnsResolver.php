<?php

declare(strict_types=1);

namespace Ruvelo\Device\Bots;

/**
 * Reverse and forward DNS lookups, behind an interface so tests (and apps
 * with their own resolver) can swap them. Bind your own implementation in the
 * container to replace SystemDnsResolver.
 */
interface DnsResolver
{
    /** The PTR hostname of an IP, without a trailing dot, or null. */
    public function reverse(string $ip): ?string;

    /**
     * The A and AAAA addresses of a hostname.
     *
     * @return list<string>
     */
    public function forward(string $hostname): array;
}
