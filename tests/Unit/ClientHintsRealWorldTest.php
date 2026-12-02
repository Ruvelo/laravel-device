<?php

declare(strict_types=1);

namespace Ruvelo\Device\Tests\Unit;

use Ruvelo\Device\Detection\ClientHints;
use Ruvelo\Device\Device;
use Ruvelo\Device\DeviceType;
use Ruvelo\Device\Testing\UserAgents;
use Ruvelo\Device\Tests\TestCase;

/**
 * Client Hints exactly as published in the documentation, GREASE brands and
 * odd spacing included. Each test cites its source (read December 2026).
 * The User-Agents are the reduced ones Chrome sends alongside: frozen
 * "Windows NT 10.0" and "Android 10; K", and a version ending in ".0.0.0".
 */
final class ClientHintsRealWorldTest extends TestCase
{
    private const CHROME_96_WINDOWS = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/96.0.0.0 Safari/537.36';

    private const CHROME_96_ANDROID = 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/96.0.0.0 Mobile Safari/537.36';

    private const CHROME_98_LINUX = 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/98.0.0.0 Safari/537.36';

    /** @see https://developer.mozilla.org/en-US/docs/Web/HTTP/Reference/Headers/Sec-CH-UA-Arch (Examples) */
    public function test_mdn_arch_example(): void
    {
        $device = Device::fromUserAgent(self::CHROME_96_WINDOWS, [
            'Sec-CH-UA' => '" Not A;Brand";v="99", "Chromium";v="96", "Google Chrome";v="96"',
            'Sec-CH-UA-Mobile' => '?0',
            'Sec-CH-UA-Platform' => '"Windows"',
            'Sec-CH-UA-Arch' => '"x86"',
        ]);

        $this->assertSame('x86', $device->architecture);
        $this->assertNull($device->bitness);
        $this->assertSame('Chrome', $device->browser->name);
        $this->assertSame('Windows', $device->os->name);
        $this->assertSame(DeviceType::Desktop, $device->type);
        $this->assertTrue($device->usedClientHints);
        $this->assertSame('x86', $device->toArray()['architecture'] ?? null);
    }

    /** @see https://developer.mozilla.org/en-US/docs/Web/HTTP/Reference/Headers/Sec-CH-UA-Bitness (Examples) */
    public function test_mdn_bitness_example(): void
    {
        $device = Device::fromUserAgent(self::CHROME_96_WINDOWS, [
            'Sec-CH-UA' => '" Not A;Brand";v="99", "Chromium";v="96", "Google Chrome";v="96"',
            'Sec-CH-UA-Mobile' => '?0',
            'Sec-CH-UA-Platform' => '"Windows"',
            'Sec-CH-UA-Bitness' => '"64"',
        ]);

        $this->assertSame('64', $device->bitness);
    }

    /** @see https://developer.mozilla.org/en-US/docs/Web/HTTP/Reference/Headers/Sec-CH-UA-Model (Examples) */
    public function test_mdn_model_example_gives_the_real_android_phone(): void
    {
        $headers = [
            'Sec-CH-UA' => '" Not A;Brand";v="99", "Chromium";v="96", "Google Chrome";v="96"',
            'Sec-CH-UA-Mobile' => '?1',
            'Sec-CH-UA-Platform' => '"Android"',
            'Sec-CH-UA-Bitness' => '"64"',
            'Sec-CH-UA-Model' => '"Pixel 3 XL"',
        ];

        $reduced = Device::fromUserAgent(self::CHROME_96_ANDROID);
        $device = Device::fromUserAgent(self::CHROME_96_ANDROID, $headers);

        $this->assertNull($reduced->model, 'the reduced User-Agent says only "K"');
        $this->assertSame('Pixel 3 XL', $device->model);
        $this->assertSame('Google', $device->brand);
        $this->assertSame(DeviceType::Phone, $device->type);
        $this->assertSame('64', $device->bitness);
    }

    /** @see https://developer.mozilla.org/en-US/docs/Web/HTTP/Reference/Headers/Sec-CH-UA-Full-Version-List (Examples) */
    public function test_mdn_full_version_list_example(): void
    {
        $device = Device::fromUserAgent(self::CHROME_98_LINUX, [
            'Sec-CH-UA' => '" Not A;Brand";v="99", "Chromium";v="98", "Google Chrome";v="98"',
            'Sec-CH-UA-Mobile' => '?0',
            'Sec-CH-UA-Full-Version-List' => '" Not A;Brand";v="99.0.0.0", "Chromium";v="98.0.4750.0", "Google Chrome";v="98.0.4750.0"',
            'Sec-CH-UA-Platform' => '"Linux"',
        ]);

        $this->assertSame('Chrome', $device->browser->name);
        $this->assertSame('98.0.4750.0', $device->browser->version);
        $this->assertSame('98.0.4750.0', $device->engine->version);
        $this->assertSame('Linux', $device->os->name);
    }

    /**
     * MDN's example is Windows 10 ("10.0.0"); Microsoft documents 1.0.0 to
     * 10.0.0 as Windows 10 and 13.0.0 and above as Windows 11.
     *
     * @see https://developer.mozilla.org/en-US/docs/Web/HTTP/Reference/Headers/Sec-CH-UA-Platform-Version (Examples)
     * @see https://learn.microsoft.com/en-us/microsoft-edge/web-platform/how-to-detect-win11
     */
    public function test_windows_10_and_11_by_platform_version(): void
    {
        $headers = fn (string $version): array => [
            'Sec-CH-UA' => '" Not A;Brand";v="99", "Chromium";v="96", "Google Chrome";v="96"',
            'Sec-CH-UA-Mobile' => '?0',
            'Sec-CH-UA-Platform' => '"Windows"',
            'Sec-CH-UA-Platform-Version' => '"'.$version.'"',
        ];

        $this->assertSame('Windows 10', (string) Device::fromUserAgent(self::CHROME_96_WINDOWS, $headers('10.0.0'))->os);
        $this->assertSame('Windows 10', (string) Device::fromUserAgent(self::CHROME_96_WINDOWS, $headers('1.0.0'))->os);
        $this->assertSame('Windows 11', (string) Device::fromUserAgent(self::CHROME_96_WINDOWS, $headers('13.0.0'))->os);
        $this->assertSame('Windows 11', (string) Device::fromUserAgent(self::CHROME_96_WINDOWS, $headers('15.0.0'))->os);

        // Without the hint, the frozen User-Agent can't tell.
        $this->assertSame('10', Device::fromUserAgent(self::CHROME_96_WINDOWS)->os->version);
    }

    /** @see https://developer.mozilla.org/en-US/docs/Web/HTTP/Reference/Headers/Sec-CH-UA (Examples: Edge and Opera) */
    public function test_mdn_brand_examples(): void
    {
        $edge = Device::fromUserAgent(self::CHROME_96_WINDOWS, ['Sec-CH-UA' => '" Not A;Brand";v="99", "Chromium";v="96", "Microsoft Edge";v="96"']);
        $opera = Device::fromUserAgent(self::CHROME_96_WINDOWS, ['Sec-CH-UA' => '"Opera";v="81", " Not;A Brand";v="99", "Chromium";v="95"']);
        $chromium = Device::fromUserAgent(self::CHROME_98_LINUX, ['Sec-CH-UA' => '"(Not(A:Brand";v="8", "Chromium";v="98"']);

        $this->assertSame('Edge', $edge->browser->name);
        $this->assertSame('Opera', $opera->browser->name);
        $this->assertSame('81', $opera->browser->version);
        $this->assertSame('95', $opera->engine->version);
        $this->assertSame('Chromium', $chromium->browser->name);
    }

    /**
     * Chrome's own example exchange: an Android phone sends the three default
     * hints; Platform-Version "10" and Arch "arm" are from the same page's table.
     *
     * @see https://developer.chrome.com/docs/privacy-security/user-agent-client-hints
     */
    public function test_chrome_docs_android_example(): void
    {
        $device = Device::fromUserAgent(UserAgents::CHROME_ANDROID, [
            'Sec-CH-UA' => '"Chromium";v="93", "Google Chrome";v="93", " Not;A Brand";v="99"',
            'Sec-CH-UA-Mobile' => '?1',
            'Sec-CH-UA-Platform' => '"Android"',
            'Sec-CH-UA-Platform-Version' => '"10"',
            'Sec-CH-UA-Arch' => '"arm"',
        ]);

        $this->assertSame('Chrome', $device->browser->name);
        $this->assertSame('Android 10', (string) $device->os);
        $this->assertSame(DeviceType::Phone, $device->type);
        $this->assertSame('arm', $device->architecture);
    }

    public function test_arch_and_bitness_ignore_junk_and_bots(): void
    {
        $hints = ClientHints::fromHeaders(['sec-ch-ua-arch' => '"<script>"', 'sec-ch-ua-bitness' => '""']);
        $this->assertNull($hints->architecture);
        $this->assertNull($hints->bitness);

        $bot = Device::fromUserAgent(UserAgents::GOOGLEBOT, ['Sec-CH-UA-Arch' => '"x86"']);
        $this->assertNull($bot->architecture);
    }

    public function test_arch_and_bitness_survive_the_cache_round_trip(): void
    {
        $device = Device::fromUserAgent(self::CHROME_96_WINDOWS, ['Sec-CH-UA-Arch' => '"arm"', 'Sec-CH-UA-Bitness' => '"64"', 'Sec-CH-UA-Platform' => '"Windows"']);
        $copy = Device::fromArray($device->toArray());

        $this->assertSame('arm', $copy?->architecture);
        $this->assertSame('64', $copy?->bitness);
        $this->assertArrayNotHasKey('architecture', Device::fromUserAgent(self::CHROME_96_WINDOWS)->toArray());
    }
}
