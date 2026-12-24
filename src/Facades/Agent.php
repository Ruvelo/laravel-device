<?php

declare(strict_types=1);

namespace Ruvelo\Device\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * Drop-in for Jenssegers\Agent\Facades\Agent, bound to the current request.
 *
 * @method static bool isMobile(?string $userAgent = null, ?array<array-key, mixed> $httpHeaders = null)
 * @method static bool isTablet(?string $userAgent = null, ?array<array-key, mixed> $httpHeaders = null)
 * @method static bool isPhone(?string $userAgent = null, ?array<array-key, mixed> $httpHeaders = null)
 * @method static bool isDesktop(?string $userAgent = null, ?array<array-key, mixed> $httpHeaders = null)
 * @method static bool isRobot(?string $userAgent = null)
 * @method static string deviceType(?string $userAgent = null)
 * @method static string|false browser(?string $userAgent = null)
 * @method static string|false platform(?string $userAgent = null)
 * @method static string|false device(?string $userAgent = null)
 * @method static string|false robot(?string $userAgent = null)
 * @method static string|float|false version(string|false|null $propertyName, string $type = 'text')
 * @method static list<string> languages(?string $acceptLanguage = null)
 * @method static bool is(string|false|null $key, ?string $userAgent = null, ?array<array-key, mixed> $httpHeaders = null)
 * @method static bool match(string|false|null $regex, ?string $userAgent = null)
 * @method static string|null setUserAgent(?string $userAgent = null)
 * @method static string|null getUserAgent()
 * @method static void setHttpHeaders(?array<array-key, mixed> $httpHeaders = null)
 * @method static array<string, string> getHttpHeaders()
 * @method static string|null getHttpHeader(string $header)
 * @method static \Ruvelo\Device\Device toDevice()
 * @method static \Ruvelo\Device\CrawlerDetect getCrawlerDetect()
 * @method static string getScriptVersion()
 * @method static list<string> getUaHttpHeaders()
 * @method static array<string, mixed> getMobileHeaders()
 * @method static bool checkHttpHeadersForMobile()
 * @method static array<string, string> getCfHeaders()
 * @method static float prepareVersionNo(string $version)
 * @method static string|null getMatchingRegex()
 * @method static array<int|string, string>|null getMatchesArray()
 *
 * @see \Ruvelo\Device\Agent
 */
final class Agent extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Ruvelo\Device\Agent::class;
    }
}
