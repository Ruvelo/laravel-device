<?php

declare(strict_types=1);

namespace Ruvelo\Device\Bots;

use Illuminate\Contracts\Cache\Repository as Cache;

/**
 * Checks a bot's claimed identity against what its operator publishes: the
 * synced IP ranges first (no network), then, only when enabled, reverse and
 * forward DNS (cached).
 */
final class BotVerifier
{
    private const MEMORY_LIMIT = 500;

    /** @var array<string, array{host: string|null, ok: bool}> */
    private array $dnsMemory = [];

    public function __construct(
        private readonly RangeStore $store,
        private readonly DnsResolver $dns,
        private readonly ?Cache $cache = null,
        private readonly bool $useDns = false,
        private readonly int $dnsTtl = 86400,
    ) {}

    public function verify(?string $bot, ?string $ip): Verification
    {
        if ($bot === null || $bot === '') {
            return new Verification(VerificationStatus::NotABot, ip: $ip, reason: 'The request does not claim to be a bot.');
        }

        $method = Operators::forBot($bot);
        if ($method === null) {
            return new Verification(VerificationStatus::Unverifiable, $bot, ip: $ip, reason: 'The operator publishes no way to verify this bot.');
        }

        $urls = [];
        foreach ($method['sources'] as $id) {
            $urls[] = Operators::SOURCES[$id]['url'];
        }
        $urls[] = $method['docs'];
        $urls = array_values(array_unique($urls));

        $make = fn (VerificationStatus $status, ?string $how = null, ?string $matched = null, ?string $reason = null): Verification => new Verification($status, $bot, $method['operator'], $ip, $how, $matched, $urls, $reason);

        $normalized = $ip === null ? null : IpRange::normalize($ip);
        if ($normalized === null) {
            return $make(VerificationStatus::Unknown, reason: 'The request has no valid IP address.');
        }

        $synced = false;
        foreach ($method['sources'] as $id) {
            $synced = $synced || $this->store->has($id);
            if (($range = $this->store->match($id, $normalized)) !== null) {
                return $make(VerificationStatus::Verified, 'ip-range', $range, "The IP is in {$method['operator']}'s published ranges.");
            }
        }

        if ($this->useDns && $method['dns'] !== []) {
            $result = $this->lookup($normalized, $method['dns']);

            return $result['ok']
                ? $make(VerificationStatus::Verified, 'dns', $result['host'], 'Reverse and forward DNS match.')
                : $make(VerificationStatus::Spoofed, 'dns', $result['host'], $result['host'] === null
                    ? 'The IP has no reverse DNS name in the operator\'s domains.'
                    : 'The reverse DNS name is not in the operator\'s domains, or does not resolve back to the IP.');
        }

        if ($synced) {
            return $make(VerificationStatus::Spoofed, 'ip-range', reason: "The IP is not in {$method['operator']}'s published ranges.");
        }

        return $make(VerificationStatus::Unknown, reason: $method['sources'] === []
            ? 'This operator is verified by DNS, which is turned off (device.bots.verification.dns).'
            : 'The IP ranges have not been synced: run php artisan device:sync-bot-ranges.');
    }

    /**
     * Reverse lookup, suffix check, then forward lookup back to the same IP.
     *
     * @param  list<string>  $domains
     * @return array{host: string|null, ok: bool}
     */
    private function lookup(string $ip, array $domains): array
    {
        $key = 'device:bot-dns:'.hash('xxh128', $ip.'|'.implode(',', $domains));

        if (isset($this->dnsMemory[$key])) {
            return $this->dnsMemory[$key];
        }

        $cached = $this->cache?->get($key);
        if (is_array($cached) && array_key_exists('host', $cached) && is_bool($cached['ok'] ?? null)) {
            $result = ['host' => is_string($cached['host']) ? $cached['host'] : null, 'ok' => $cached['ok']];
        } else {
            $result = $this->resolve($ip, $domains);
            $this->cache?->put($key, $result, $this->dnsTtl);
        }

        if (count($this->dnsMemory) >= self::MEMORY_LIMIT) {
            array_shift($this->dnsMemory);
        }

        return $this->dnsMemory[$key] = $result;
    }

    /**
     * @param  list<string>  $domains
     * @return array{host: string|null, ok: bool}
     */
    private function resolve(string $ip, array $domains): array
    {
        $host = $this->dns->reverse($ip);
        if ($host === null) {
            return ['host' => null, 'ok' => false];
        }
        $host = rtrim(strtolower($host), '.');

        $inDomain = false;
        foreach ($domains as $domain) {
            if ($host === $domain || str_ends_with($host, '.'.$domain)) {
                $inDomain = true;
                break;
            }
        }
        if (! $inDomain) {
            return ['host' => $host, 'ok' => false];
        }

        $packed = IpRange::pack($ip);
        foreach ($this->dns->forward($host) as $address) {
            if (IpRange::pack($address) === $packed) {
                return ['host' => $host, 'ok' => true];
            }
        }

        return ['host' => $host, 'ok' => false];
    }
}
