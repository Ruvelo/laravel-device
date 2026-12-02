<?php

declare(strict_types=1);

namespace Ruvelo\Device\Testing;

use Ruvelo\Device\Bots\DnsResolver;

/**
 * A DNS resolver for tests: no network, answers from the maps you give.
 *
 *     $this->app->instance(DnsResolver::class, new FakeDns(
 *         reverse: ['66.249.66.1' => 'crawl-66-249-66-1.googlebot.com'],
 *         forward: ['crawl-66-249-66-1.googlebot.com' => ['66.249.66.1']],
 *     ));
 */
final class FakeDns implements DnsResolver
{
    /** @var list<string> */
    public array $lookups = [];

    /**
     * @param  array<string, string>  $reverse  IP => hostname
     * @param  array<string, list<string>>  $forward  Hostname => IPs
     */
    public function __construct(
        private readonly array $reverse = [],
        private readonly array $forward = [],
    ) {}

    public function reverse(string $ip): ?string
    {
        $this->lookups[] = "PTR {$ip}";

        return $this->reverse[$ip] ?? null;
    }

    public function forward(string $hostname): array
    {
        $this->lookups[] = "A {$hostname}";

        return $this->forward[$hostname] ?? [];
    }
}
