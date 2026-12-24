<?php

declare(strict_types=1);

namespace Ruvelo\Device\Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Ruvelo\Device\Detector;
use Ruvelo\Device\Logs\AccessLog;
use Ruvelo\Device\Logs\LogAnalysis;
use Ruvelo\Device\Testing\UserAgents;

final class AccessLogTest extends TestCase
{
    private const LOG = __DIR__.'/../Fixtures/logs/access.log';

    public function test_it_reads_the_combined_format(): void
    {
        $log = new AccessLog(self::LOG);

        $this->assertSame(
            ['ip' => '203.0.113.7', 'user_agent' => UserAgents::IPHONE],
            $log->parse('203.0.113.7 - frank [24/Dec/2026:10:00:00 +0100] "GET /a?b=\"c\" HTTP/2.0" 200 512 "https://example.com/" "'.UserAgents::IPHONE.'"'),
        );
        $this->assertSame('', $log->parse('2001:db8::1 - - [24/Dec/2026:10:00:00 +0100] "GET / HTTP/1.1" 404 - "-" "-"')['user_agent'] ?? null);
        $this->assertNull($log->parse('203.0.113.7 - - [24/Dec/2026:10:00:00 +0100] "GET / HTTP/1.1" 200 512'));
        $this->assertNull($log->parse('not a log line'));
    }

    public function test_it_unescapes_quotes_and_nginx_hex_escapes(): void
    {
        $log = new AccessLog(self::LOG);

        $this->assertSame('Agent "quoted" \\ é', $log->parse('1.2.3.4 - - [24/Dec/2026:10:00:00 +0100] "GET / HTTP/1.1" 200 1 "-" "Agent \"quoted\" \\\\ \xC3\xA9"')['user_agent'] ?? null);
        $this->assertSame("Agent \"x\" \x01", $log->parse('1.2.3.4 - - [24/Dec/2026:10:00:00 +0100] "GET / HTTP/1.1" 200 1 "-" "Agent \x22x\x22 \x01"')['user_agent'] ?? null);
    }

    public function test_it_streams_the_file_and_gzipped_files_alike(): void
    {
        $gz = sys_get_temp_dir().'/device-access-'.bin2hex(random_bytes(4)).'.log.gz';
        file_put_contents($gz, gzencode((string) file_get_contents(self::LOG)));

        try {
            $plain = iterator_to_array((new AccessLog(self::LOG))->requests(), false);

            $this->assertCount(22, $plain);
            $this->assertSame($plain, iterator_to_array((new AccessLog($gz))->requests(), false));
        } finally {
            unlink($gz);
        }
    }

    public function test_one_user_agent_per_line(): void
    {
        $this->assertSame(['ip' => null, 'user_agent' => 'curl/8.0'], (new AccessLog(self::LOG, 'user-agents'))->parse('curl/8.0'));
    }

    public function test_an_unknown_format_is_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new AccessLog(self::LOG, 'common');
    }

    public function test_a_missing_file_is_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        iterator_to_array((new AccessLog('/nonexistent/access.log'))->requests());
    }

    public function test_the_analysis_counts_each_group(): void
    {
        $analysis = new LogAnalysis(new Detector);
        foreach ((new AccessLog(self::LOG))->requests() as $request) {
            $analysis->add($request['user_agent'] ?? null, $request['ip'] ?? null);
        }

        $this->assertSame(21, $analysis->requests);
        $this->assertSame(1, $analysis->unreadable);
        $this->assertSame(['humans' => 7, 'search' => 4, 'ai' => 7, 'other-bots' => 2, 'unknown' => 1], $analysis->groups);
        $this->assertSame(['GPTBot' => 3, 'ClaudeBot' => 2, 'ChatGPT-User' => 1, 'PerplexityBot' => 1], LogAnalysis::top($analysis->aiBots, 10));
        $this->assertSame(['Chrome' => 3, 'Safari' => 2, 'Firefox' => 1, 'Samsung Internet' => 1], LogAnalysis::top($analysis->browsers, 10));
        $this->assertSame(['Windows' => 4, 'iOS' => 2], LogAnalysis::top($analysis->systems, 2));
        $this->assertSame(['desktop' => 4, 'phone' => 3], LogAnalysis::top($analysis->types, 10));
        $this->assertSame(33.3, $analysis->share($analysis->groups['ai']));
        $this->assertNull($analysis->toArray()['verification']);
    }
}
