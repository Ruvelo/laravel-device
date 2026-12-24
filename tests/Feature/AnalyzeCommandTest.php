<?php

declare(strict_types=1);

namespace Ruvelo\Device\Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Ruvelo\Device\Detector;
use Ruvelo\Device\Testing\FakeDns;
use Ruvelo\Device\Tests\Concerns\FakesBotRanges;
use Ruvelo\Device\Tests\TestCase;

final class AnalyzeCommandTest extends TestCase
{
    use FakesBotRanges;

    private const LOG = __DIR__.'/../Fixtures/logs/access.log';

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpBotRanges();
    }

    protected function tearDown(): void
    {
        $this->tearDownBotRanges();
        parent::tearDown();
    }

    public function test_it_splits_the_log_into_people_and_kinds_of_bots(): void
    {
        $this->artisan('device:analyze', ['path' => self::LOG])
            ->expectsTable(['Who', 'Requests', 'Share'], [
                ['Humans', '7', '33.3%'],
                ['Search engines', '4', '19.0%'],
                ['AI', '7', '33.3%'],
                ['Other bots', '2', '9.5%'],
                ['Unknown', '1', '4.8%'],
                ['All', '21', '100.0%'],
            ])
            ->expectsOutputToContain('GPTBot')
            ->expectsOutputToContain('Samsung Internet')
            ->expectsOutputToContain('run php artisan device:sync-bot-ranges')
            ->expectsOutputToContain('1 line wasn\'t in the combined format')
            ->assertSuccessful();
    }

    public function test_json_lists_the_top_ones(): void
    {
        Artisan::call('device:analyze', ['path' => self::LOG, '--json' => true, '--top' => 2]);
        $json = json_decode(Artisan::output(), true);

        $this->assertSame(21, $json['requests']);
        $this->assertSame(['GPTBot' => 3, 'ClaudeBot' => 2], $json['ai_bots']);
        $this->assertSame(['Chrome' => 3, 'Safari' => 2], $json['browsers']);
        $this->assertSame(['ai-crawler' => 5, 'search' => 4, 'ai-assistant' => 1, 'ai-search' => 1, 'social' => 1, 'tool' => 1], $json['bot_categories']);
        $this->assertNull($json['verification']);
    }

    public function test_claimed_bots_are_checked_against_synced_ranges_without_dns(): void
    {
        config()->set('device.bots.verification.dns', true);
        $this->syncRanges();
        $dns = $this->fakeDns(new FakeDns);

        Artisan::call('device:analyze', ['path' => self::LOG, '--json' => true]);
        $json = json_decode(Artisan::output(), true);

        // Googlebot 2, GPTBot 1, ClaudeBot 1 in range; Googlebot 1, GPTBot 2, ClaudeBot 1 not.
        $this->assertSame(['verified' => 4, 'spoofed' => 4, 'spoofed_bots' => ['GPTBot' => 2, 'ClaudeBot' => 1, 'Googlebot' => 1]], $json['verification']);
        $this->assertSame([], $dns->lookups);
    }

    public function test_gzipped_logs_are_read_too(): void
    {
        $gz = sys_get_temp_dir().'/device-access-'.bin2hex(random_bytes(4)).'.log.gz';
        file_put_contents($gz, gzencode((string) file_get_contents(self::LOG)));

        try {
            Artisan::call('device:analyze', ['path' => $gz, '--json' => true]);
            $this->assertSame(21, json_decode(Artisan::output(), true)['requests']);
        } finally {
            unlink($gz);
        }
    }

    public function test_it_fails_on_a_missing_file_a_bad_format_or_an_empty_result(): void
    {
        $this->artisan('device:analyze', ['path' => '/nonexistent/access.log'])->expectsOutputToContain("Can't read")->assertFailed();
        $this->artisan('device:analyze', ['path' => self::LOG, '--format' => 'common'])->expectsOutputToContain('Unknown log format')->assertFailed();
        $this->artisan('device:analyze', ['path' => self::LOG, '--top' => '0'])->assertFailed();
        $this->artisan('device:analyze', ['path' => __FILE__])->expectsOutputToContain("aren't in the combined format")->assertFailed();
    }

    public function test_it_doesnt_fill_the_cache(): void
    {
        config()->set('device.cache.store', 'array');
        $this->app->forgetInstance(Detector::class);

        Artisan::call('device:analyze', ['path' => self::LOG]);

        $this->assertSame([], (fn (): array => $this->storage)->call(cache()->store('array')->getStore()));
    }
}
