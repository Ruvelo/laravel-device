<?php

declare(strict_types=1);

namespace Ruvelo\Device\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Ruvelo\Device\Bots\IpRange;

final class IpRangeTest extends TestCase
{
    /** @return iterable<string, array{string, string, bool}> */
    public static function cases(): iterable
    {
        yield 'IPv4 inside' => ['66.249.64.0/27', '66.249.64.31', true];
        yield 'IPv4 first address' => ['66.249.64.0/27', '66.249.64.0', true];
        yield 'IPv4 just past the end' => ['66.249.64.0/27', '66.249.64.32', false];
        yield 'IPv4 just before the start' => ['66.249.64.0/27', '66.249.63.255', false];
        yield 'IPv4 /32 itself' => ['18.97.43.80/32', '18.97.43.80', true];
        yield 'IPv4 /32 neighbour' => ['18.97.43.80/32', '18.97.43.81', false];
        yield 'bare address as /32' => ['136.71.21.147', '136.71.21.147', true];
        yield 'IPv4 /0' => ['0.0.0.0/0', '203.0.113.9', true];
        yield 'prefix not on a byte boundary' => ['216.73.216.0/22', '216.73.219.255', true];
        yield 'prefix not on a byte boundary, outside' => ['216.73.216.0/22', '216.73.220.0', false];
        yield 'host bits set in the network' => ['10.1.2.3/24', '10.1.2.200', true];
        yield 'IPv6 inside' => ['2001:4860:4801:10::/64', '2001:4860:4801:10:ffff:ffff:ffff:ffff', true];
        yield 'IPv6 outside' => ['2001:4860:4801:10::/64', '2001:4860:4801:11::1', false];
        yield 'IPv6 /124' => ['2001:4860:c::10/124', '2001:4860:c::1f', true];
        yield 'IPv6 /124 outside' => ['2001:4860:c::10/124', '2001:4860:c::20', false];
        yield 'IPv6 /128' => ['2600:1f28:365:8000::1/128', '2600:1f28:365:8000::1', true];
        yield 'IPv6 /0' => ['::/0', '2a00:1450::1', true];
        yield 'IPv6 written differently' => ['2001:db8::/32', '2001:0DB8:0000::0001', true];
        yield 'IPv4-mapped IPv6 address' => ['66.249.64.0/27', '::ffff:66.249.64.5', true];
        yield 'IPv4-mapped IPv6 range' => ['::ffff:66.249.64.0/123', '66.249.64.5', true];
        yield 'IPv4 address, IPv6 range' => ['2001:db8::/32', '66.249.64.5', false];
        yield 'IPv6 address, IPv4 range' => ['0.0.0.0/0', '2001:db8::1', false];
        yield 'prefix too long' => ['1.2.3.0/33', '1.2.3.4', false];
        yield 'IPv6 prefix too long' => ['2001:db8::/129', '2001:db8::1', false];
        yield 'not a prefix length' => ['1.2.3.0/x', '1.2.3.4', false];
        yield 'not an address' => ['1.2.3.0/24', 'example.com', false];
        yield 'empty address' => ['1.2.3.0/24', '', false];
        yield 'garbage range' => ['not-a-range', '1.2.3.4', false];
    }

    #[DataProvider('cases')]
    public function test_contains(string $cidr, string $ip, bool $expected): void
    {
        $this->assertSame($expected, IpRange::contains($cidr, $ip));
    }

    public function test_normalize(): void
    {
        $this->assertSame('2001:db8::1', IpRange::normalize('2001:0DB8:0000:0000:0000:0000:0000:0001'));
        $this->assertSame('1.2.3.4', IpRange::normalize('::ffff:1.2.3.4'));
        $this->assertSame('fe80::1', IpRange::normalize('fe80::1%eth0'));
        $this->assertNull(IpRange::normalize('1.2.3.4/32'));
        $this->assertNull(IpRange::normalize('999.1.1.1'));
    }
}
