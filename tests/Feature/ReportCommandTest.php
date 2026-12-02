<?php

declare(strict_types=1);

namespace Ruvelo\Device\Tests\Feature;

use Illuminate\Support\Carbon;
use Ruvelo\Device\Insights\Insights;
use Ruvelo\Device\Tests\TestCase;

final class ReportCommandTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('cache.default', 'array');
        $app['config']->set('device.insights.enabled', true);
    }

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-03 12:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_it_prints_one_row_per_day_and_a_column_per_bucket_seen(): void
    {
        $insights = app(Insights::class);
        $insights->count('human', 40, now()->subDay());
        $insights->count('human', 50);
        $insights->count('bot:ai-crawler', 10);

        $this->artisan('device:report --days=2')
            ->expectsTable(['Day', 'Humans', 'AI crawler', 'All'], [
                ['2026-12-02', '40', '0', '40'],
                ['2026-12-03', '50', '10', '60'],
                ['Total', '90', '10', '100'],
            ])
            ->expectsOutputToContain('Humans 90%, bots 10% (AI 10%).')
            ->assertSuccessful();
    }

    public function test_json_output(): void
    {
        app(Insights::class)->count('bot:search', 3);

        $this->artisan('device:report --days=1 --json')
            ->expectsOutputToContain('"bot:search": 3')
            ->assertSuccessful();
    }

    public function test_nothing_counted(): void
    {
        $this->artisan('device:report')->expectsOutputToContain('Nothing counted in the last 7 days')->assertSuccessful();
    }

    public function test_it_says_when_insights_are_off(): void
    {
        config()->set('device.insights.enabled', false);
        $this->app->forgetInstance(Insights::class);

        $this->artisan('device:report')->expectsOutputToContain('Insights are off')->assertSuccessful();
    }

    public function test_bad_days(): void
    {
        $this->artisan('device:report --days=0')->assertFailed();
        $this->artisan('device:report --days=abc')->assertFailed();
    }
}
