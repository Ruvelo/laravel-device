<?php

declare(strict_types=1);

namespace Ruvelo\Device\Bots;

/**
 * IPv4 and IPv6 address and CIDR helpers, without any extension beyond
 * what PHP always has (inet_pton).
 */
final class IpRange
{
    /**
     * The packed (binary) form of an address, with IPv4-mapped IPv6
     * addresses (::ffff:1.2.3.4) turned into plain IPv4. Null when invalid.
     */
    public static function pack(string $ip): ?string
    {
        $ip = trim($ip);
        if ($ip === '' || str_contains($ip, '/')) {
            return null;
        }

        // Zone ids (fe80::1%eth0) are local to the machine.
        if (($percent = strpos($ip, '%')) !== false) {
            $ip = substr($ip, 0, $percent);
        }

        $packed = @inet_pton($ip);
        if ($packed === false) {
            return null;
        }

        if (strlen($packed) === 16 && str_starts_with($packed, str_repeat("\0", 10)."\xff\xff")) {
            return substr($packed, 12);
        }

        return $packed;
    }

    /** The canonical text form of an address ("2001:db8::1"), or null when invalid. */
    public static function normalize(string $ip): ?string
    {
        $packed = self::pack($ip);

        return $packed === null ? null : (inet_ntop($packed) ?: null);
    }

    /**
     * A CIDR as [packed network, prefix length], or null when it isn't one.
     * A bare address counts as a single-address range (/32 or /128).
     *
     * @return array{0: string, 1: int}|null
     */
    public static function parse(string $cidr): ?array
    {
        $cidr = trim($cidr);
        $bits = null;

        if (str_contains($cidr, '/')) {
            [$cidr, $length] = explode('/', $cidr, 2);
            if (! preg_match('/^\d{1,3}$/', $length)) {
                return null;
            }
            $bits = (int) $length;
        }

        $network = self::pack($cidr);
        if ($network === null) {
            return null;
        }

        $max = strlen($network) * 8;
        $bits ??= $max;

        // An IPv4-mapped IPv6 range (::ffff:0:0/96 and longer) becomes IPv4.
        if ($max === 32 && str_contains($cidr, ':')) {
            $bits -= 96;
            if ($bits < 0) {
                return null;
            }
        }

        return $bits > $max ? null : [$network, $bits];
    }

    /** True when the address is inside the CIDR. False for anything invalid or of the other IP version. */
    public static function contains(string $cidr, string $ip): bool
    {
        $range = self::parse($cidr);
        $packed = self::pack($ip);

        return $range !== null && $packed !== null && self::packedContains($range[0], $range[1], $packed);
    }

    /** As contains(), with both sides already packed. */
    public static function packedContains(string $network, int $bits, string $ip): bool
    {
        if (strlen($network) !== strlen($ip)) {
            return false;
        }

        $bytes = intdiv($bits, 8);
        if ($bytes > 0 && strncmp($network, $ip, $bytes) !== 0) {
            return false;
        }

        $rest = $bits % 8;
        if ($rest === 0) {
            return true;
        }

        $mask = (0xFF << (8 - $rest)) & 0xFF;

        return (ord($network[$bytes]) & $mask) === (ord($ip[$bytes]) & $mask);
    }
}
