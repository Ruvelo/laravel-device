<?php

declare(strict_types=1);

namespace Ruvelo\Device\Tests\Feature;

use Illuminate\Support\Facades\Route;
use Ruvelo\Device\Insights\Insights;
use Ruvelo\Device\Testing\UserAgents;
use Ruvelo\Device\Tests\Concerns\FakesBotRanges;
use Ruvelo\Device\Tests\TestCase;

/**
 * Insights split bots into verified and unverified with the package's own bot
 * verification, once it has ranges to check against.
 */
final class InsightsVerificationTest extends TestCase
{
    use FakesBotRanges;

    private const META = 'meta-externalagent/1.1 (+https://developers.facebook.com/docs/sharing/webmasters/crawler)';

    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('cache.default', 'array');
        $app['config']->set('device.insights.enabled', true);
    }

    protected function defineRoutes($router): void
    {
        Route::middleware('web')->get('/page', fn () => 'ok');
    }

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

    public function test_bots_are_split_once_ranges_are_synced(): void
    {
        $this->syncRanges();

        $this->visit(UserAgents::GOOGLEBOT, '66.249.64.5');     // in Google's ranges
        $this->visit(UserAgents::GOOGLEBOT, '203.0.113.9');     // an impostor
        $this->visit(UserAgents::GPTBOT, '132.196.86.10');      // in OpenAI's ranges
        $this->visit(self::META, '203.0.113.9');                // Meta publishes no method
        $this->visit(UserAgents::IPHONE, '203.0.113.9');

        $this->assertSame([
            'human' => 1,
            'bot:search:verified' => 1,
            'bot:search:unverified' => 1,
            'bot:ai-crawler' => 1,
            'bot:ai-crawler:verified' => 1,
        ], app(Insights::class)->report(1)->totals());
    }

    public function test_nothing_is_split_before_the_ranges_are_synced(): void
    {
        $this->visit(UserAgents::GOOGLEBOT, '203.0.113.9');

        $this->assertSame(['bot:search' => 1], app(Insights::class)->report(1)->totals());
    }

    public function test_the_split_can_be_turned_off(): void
    {
        config()->set('device.insights.verify_bots', false);
        $this->app->forgetInstance(Insights::class);
        $this->syncRanges();

        $this->visit(UserAgents::GOOGLEBOT, '203.0.113.9');

        $this->assertSame(['bot:search' => 1], app(Insights::class)->report(1)->totals());
    }

    private function visit(string $userAgent, string $ip): void
    {
        $this->withHeader('User-Agent', $userAgent)->withServerVariables(['REMOTE_ADDR' => $ip])->get('/page')->assertOk();
    }
}
