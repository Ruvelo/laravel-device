<?php

declare(strict_types=1);

namespace Ruvelo\Device\Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Orchestra\Testbench\Attributes\DefineEnvironment;
use Ruvelo\Device\Device;
use Ruvelo\Device\Insights\Insights;
use Ruvelo\Device\Insights\Stores\CacheStore;
use Ruvelo\Device\Insights\Stores\DatabaseStore;
use Ruvelo\Device\Testing\UserAgents;
use Ruvelo\Device\Tests\TestCase;

final class InsightsTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('cache.default', 'array');
    }

    protected function enableInsights($app): void
    {
        $app['config']->set('device.insights.enabled', true);
    }

    protected function useDatabase($app): void
    {
        $this->enableInsights($app);
        $app['config']->set('device.insights.driver', 'database');
    }

    protected function defineRoutes($router): void
    {
        Route::middleware('web')->get('/page', fn () => 'ok');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_nothing_is_counted_by_default(): void
    {
        $this->withHeader('User-Agent', UserAgents::IPHONE)->get('/page')->assertOk();

        $this->assertFalse(app(Insights::class)->enabled());
        $this->assertSame(0, app(Insights::class)->report(1)->total());
    }

    #[DefineEnvironment('enableInsights')]
    public function test_web_requests_are_counted_by_category(): void
    {
        foreach ([UserAgents::IPHONE, UserAgents::CHROME_WINDOWS, UserAgents::GOOGLEBOT, UserAgents::GPTBOT, UserAgents::CHATGPT_USER, 'SomethingCrawler/1.0', ''] as $userAgent) {
            $this->withHeader('User-Agent', $userAgent)->get('/page')->assertOk();
        }

        $report = app(Insights::class)->report(1);

        $this->assertSame([
            'human' => 2,
            'bot:search' => 1,
            'bot:ai-crawler' => 1,
            'bot:ai-assistant' => 1,
            'bot:other' => 1,
            'unknown' => 1,
        ], $report->totals());
        $this->assertSame(2, $report->humans());
        $this->assertSame(4, $report->bots());
        $this->assertSame(2, $report->aiBots());
        $this->assertSame(7, $report->total());
    }

    public function test_buckets_and_labels(): void
    {
        $insights = app(Insights::class);

        $this->assertSame('human', $insights->bucketFor(Device::fromUserAgent(UserAgents::SAMSUNG_GALAXY)));
        $this->assertSame('bot:ai-crawler', $insights->bucketFor(Device::fromUserAgent(UserAgents::CLAUDEBOT)));
        $this->assertSame('bot:tool', $insights->bucketFor(Device::fromUserAgent(UserAgents::CURL)));
        $this->assertSame('unknown', $insights->bucketFor(Device::fromUserAgent('')));
        $this->assertSame('AI crawler', Insights::label('bot:ai-crawler'));
        $this->assertSame('Search engine (verified)', Insights::label('bot:search:verified'));
        $this->assertSame('Humans', Insights::label('human'));
    }

    public function test_a_verifier_splits_bots_into_verified_and_unverified(): void
    {
        $insights = new Insights(new CacheStore(Cache::store('array')));
        $insights->verifyBotsUsing(fn (Device $device, ?Request $request): ?bool => match ($device->botName) {
            'Googlebot' => true,
            'GPTBot' => false,
            default => null,
        });

        $this->assertSame('bot:search:verified', $insights->bucketFor(Device::fromUserAgent(UserAgents::GOOGLEBOT)));
        $this->assertSame('bot:ai-crawler:unverified', $insights->bucketFor(Device::fromUserAgent(UserAgents::GPTBOT)));
        $this->assertSame('bot:other', $insights->bucketFor(Device::fromUserAgent('FooBot/1.0')));
        $this->assertSame('human', $insights->bucketFor(Device::fromUserAgent(UserAgents::IPHONE)));
    }

    public function test_counts_are_kept_per_day(): void
    {
        $insights = new Insights(new CacheStore(Cache::store('array')));

        Carbon::setTestNow('2026-12-01 23:59:00');
        $insights->record(Device::fromUserAgent(UserAgents::IPHONE));
        Carbon::setTestNow('2026-12-03 10:00:00');
        $insights->record(Device::fromUserAgent(UserAgents::IPHONE));
        $insights->record(Device::fromUserAgent(UserAgents::GPTBOT));

        $report = $insights->report(3);

        $this->assertSame(['2026-12-01', '2026-12-02', '2026-12-03'], array_keys($report->days));
        $this->assertSame([1, 0, 1], $report->series('human'));
        $this->assertSame([0, 0, 1], $report->series('ai'));
        $this->assertSame(1, $insights->report(1)->humans());
    }

    public function test_sampling_weighs_counted_requests(): void
    {
        $never = new Insights(new CacheStore(Cache::store('array')), sampleRate: 0.0);
        $tenth = new Insights($store = new CacheStore(Cache::store('array')), sampleRate: 0.1);

        $never->record(Device::fromUserAgent(UserAgents::IPHONE));
        $this->assertSame(0, $never->report(1)->total());

        mt_srand(42);
        for ($i = 0; $i < 1000; $i++) {
            $tenth->record(Device::fromUserAgent(UserAgents::IPHONE));
        }
        mt_srand();

        $total = $tenth->report(1)->total();
        $this->assertSame(0, $total % 10, 'each counted request weighs 10');
        $this->assertGreaterThan(500, $total);
        $this->assertLessThan(1500, $total);
    }

    public function test_a_disabled_instance_records_nothing(): void
    {
        $insights = new Insights(new CacheStore(Cache::store('array')), enabled: false);
        $insights->record(Device::fromUserAgent(UserAgents::IPHONE));

        $this->assertSame(0, $insights->report(1)->total());
    }

    public function test_a_failing_store_never_breaks_the_request(): void
    {
        $insights = new Insights(new DatabaseStore(DB::connection(), 'missing_table'));

        $insights->record(Device::fromUserAgent(UserAgents::IPHONE));

        $this->assertTrue(true, 'no exception');
    }

    #[DefineEnvironment('useDatabase')]
    public function test_the_database_store_upserts_one_row_per_day_and_bucket(): void
    {
        $this->runInsightsMigration();

        for ($i = 0; $i < 3; $i++) {
            $this->withHeader('User-Agent', UserAgents::IPHONE)->get('/page');
        }
        $this->withHeader('User-Agent', UserAgents::GOOGLEBOT)->get('/page');

        $this->assertSame(2, DB::table('device_insights')->count());
        $this->assertSame(3, (int) DB::table('device_insights')->where('bucket', 'human')->value('hits'));
        $this->assertSame(['human' => 3, 'bot:search' => 1], app(Insights::class)->report(7)->totals());

        // No personal data: only these columns exist.
        $this->assertSame(['id', 'day', 'bucket', 'hits'], array_keys((array) DB::table('device_insights')->first()));
    }

    #[DefineEnvironment('useDatabase')]
    public function test_the_database_store_prunes_old_days(): void
    {
        $this->runInsightsMigration();
        $store = new DatabaseStore(DB::connection(), 'device_insights', keepDays: 30);

        // Written directly: increment() also prunes now and then, at random,
        // which would delete the old row before prune() is asked to.
        DB::table('device_insights')->insert([
            ['day' => now()->subDays(40)->toDateString(), 'bucket' => 'human', 'hits' => 5],
            ['day' => now()->toDateString(), 'bucket' => 'human', 'hits' => 1],
        ]);

        $this->assertSame(1, $store->prune());
        $this->assertSame(1, DB::table('device_insights')->count());
    }

    private function runInsightsMigration(): void
    {
        $migration = require __DIR__.'/../../database/migrations/create_device_insights_table.php.stub';
        $migration->up();
    }
}
