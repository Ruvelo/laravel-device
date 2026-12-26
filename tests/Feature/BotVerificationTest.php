<?php

declare(strict_types=1);

namespace Ruvelo\Device\Tests\Feature;

use Illuminate\Http\Client\Factory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Ruvelo\Device\Bots\Bot;
use Ruvelo\Device\Bots\BotVerifier;
use Ruvelo\Device\Bots\Operators;
use Ruvelo\Device\Bots\RangeStore;
use Ruvelo\Device\Bots\VerificationStatus;
use Ruvelo\Device\Device;
use Ruvelo\Device\Testing\FakeDns;
use Ruvelo\Device\Testing\UserAgents;
use Ruvelo\Device\Tests\Concerns\FakesBotRanges;
use Ruvelo\Device\Tests\TestCase;

final class BotVerificationTest extends TestCase
{
    use FakesBotRanges;

    private const META = 'meta-externalagent/1.1 (+https://developers.facebook.com/docs/sharing/webmasters/crawler)';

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

    protected function defineRoutes($router): void
    {
        Route::get('/verify', fn (Request $request) => response()->json($request->bot()->verification()));
    }

    private function bot(string $userAgent, string $ip): Bot
    {
        $request = Request::create('/', 'GET', server: ['HTTP_USER_AGENT' => $userAgent, 'REMOTE_ADDR' => $ip]);

        return Device::bot($request);
    }

    public function test_a_real_googlebot_in_range_is_verified(): void
    {
        $this->syncRanges();

        $bot = $this->bot(UserAgents::GOOGLEBOT, '66.249.64.12');

        $this->assertTrue($bot->isVerified());
        $this->assertSame('Googlebot', $bot->name);
        $this->assertSame('ip-range', $bot->verification()->method);
        $this->assertSame('66.249.64.0/27', $bot->verification()->matched);
        $this->assertSame('Google', $bot->verification()->operator);
        $this->assertContains('https://developers.google.com/static/crawling/ipranges/common-crawlers.json', $bot->verification()->sources);
    }

    public function test_a_spoofed_user_agent_from_a_random_ip_is_not_verified(): void
    {
        $this->syncRanges();

        $bot = $this->bot(UserAgents::GOOGLEBOT, '203.0.113.50');

        $this->assertFalse($bot->isVerified());
        $this->assertTrue($bot->isSpoofed());
        $this->assertSame(VerificationStatus::Spoofed, $bot->verification()->status);
    }

    public function test_googlebot_from_another_google_list_is_not_verified(): void
    {
        $this->syncRanges();

        // GPTBot's range, Googlebot's User-Agent.
        $this->assertFalse($this->bot(UserAgents::GOOGLEBOT, '132.196.86.10')->isVerified());
        $this->assertTrue($this->bot(UserAgents::GPTBOT, '132.196.86.10')->isVerified());
    }

    public function test_ipv6_addresses_are_matched(): void
    {
        $this->syncRanges();

        $this->assertTrue($this->bot(UserAgents::GOOGLEBOT, '2001:4860:4801:10::2a')->isVerified());
        $this->assertFalse($this->bot(UserAgents::GOOGLEBOT, '2001:4860:4801:11::2a')->isVerified());
    }

    public function test_an_operator_without_a_method_is_null(): void
    {
        $this->syncRanges();

        $bot = $this->bot(self::META, '203.0.113.50');

        $this->assertSame('Meta-ExternalAgent', $bot->name);
        $this->assertNull($bot->isVerified());
        $this->assertSame(VerificationStatus::Unverifiable, $bot->verification()->status);
        $this->assertFalse($bot->isSpoofed());
    }

    public function test_nothing_is_known_before_the_ranges_are_synced(): void
    {
        $bot = $this->bot(UserAgents::GOOGLEBOT, '66.249.64.12');

        $this->assertNull($bot->isVerified());
        $this->assertSame(VerificationStatus::Unknown, $bot->verification()->status);
        $this->assertStringContainsString('device:sync-bot-ranges', (string) $bot->verification()->reason);
    }

    public function test_people_are_not_bots(): void
    {
        $bot = $this->bot(UserAgents::IPHONE, '203.0.113.50');

        $this->assertFalse($bot->isBot());
        $this->assertNull($bot->isVerified());
        $this->assertSame(VerificationStatus::NotABot, $bot->verification()->status);
    }

    public function test_no_network_is_used_during_a_request(): void
    {
        $this->syncRanges();
        Http::swap(new Factory);
        Http::preventStrayRequests();
        $dns = $this->fakeDns(new FakeDns);

        $this->assertFalse($this->bot(UserAgents::GOOGLEBOT, '203.0.113.50')->isVerified());
        $this->assertTrue($this->bot(UserAgents::GOOGLEBOT, '66.249.64.1')->isVerified());
        $this->assertSame([], $dns->lookups);
        Http::assertNothingSent();
    }

    public function test_dns_verifies_when_enabled(): void
    {
        config()->set('device.bots.verification.dns', true);
        $dns = $this->fakeDns(new FakeDns(
            reverse: ['66.249.70.1' => 'crawl-66-249-70-1.googlebot.com.'],
            forward: ['crawl-66-249-70-1.googlebot.com' => ['66.249.70.1']],
        ));

        $bot = $this->bot(UserAgents::GOOGLEBOT, '66.249.70.1');

        $this->assertTrue($bot->isVerified());
        $this->assertSame('dns', $bot->verification()->method);
        $this->assertSame('crawl-66-249-70-1.googlebot.com', $bot->verification()->matched);
        $this->assertSame(['PTR 66.249.70.1', 'A crawl-66-249-70-1.googlebot.com'], $dns->lookups);
    }

    public function test_dns_rejects_lookalike_domains_and_forward_mismatches(): void
    {
        config()->set('device.bots.verification.dns', true);
        $this->fakeDns(new FakeDns(
            reverse: [
                '198.51.100.1' => 'crawl.googlebot.com.evil.example',
                '198.51.100.2' => 'fakegooglebot.com',
                '198.51.100.3' => 'crawl-1.googlebot.com',
                '198.51.100.4' => 'crawl-4.bc.googleusercontent.com',
            ],
            forward: ['crawl-1.googlebot.com' => ['66.249.70.1']],
        ));

        foreach (['198.51.100.1', '198.51.100.2', '198.51.100.3', '198.51.100.4', '198.51.100.5'] as $ip) {
            $this->assertFalse($this->bot(UserAgents::GOOGLEBOT, $ip)->isVerified(), $ip);
        }
    }

    public function test_dns_answers_are_cached(): void
    {
        config()->set('device.bots.verification.dns', true);
        $dns = $this->fakeDns(new FakeDns(
            reverse: ['157.55.39.1' => 'msnbot-157-55-39-1.search.msn.com'],
            forward: ['msnbot-157-55-39-1.search.msn.com' => ['157.55.39.1']],
        ));

        $this->assertTrue($this->bot(UserAgents::BINGBOT, '157.55.39.1')->isVerified());

        // A fresh verifier, so only the cache store can answer.
        $this->app->forgetInstance(BotVerifier::class);
        $this->assertTrue($this->bot(UserAgents::BINGBOT, '157.55.39.1')->isVerified());

        $this->assertCount(2, $dns->lookups);
    }

    public function test_dns_misses_are_cached_too(): void
    {
        // A slow resolver is paid once per IP a day, even when there is no answer.
        config()->set('device.bots.verification.dns', true);
        $dns = $this->fakeDns(new FakeDns);

        $this->assertFalse($this->bot(UserAgents::BINGBOT, '203.0.113.9')->isVerified());

        $this->app->forgetInstance(BotVerifier::class);
        $this->assertFalse($this->bot(UserAgents::BINGBOT, '203.0.113.9')->isVerified());

        $this->assertSame(['PTR 203.0.113.9'], $dns->lookups);
    }

    public function test_dns_only_operators_are_unknown_while_dns_is_off(): void
    {
        $yandex = 'Mozilla/5.0 (compatible; YandexBot/3.0; +http://yandex.com/bots)';

        $this->assertNull($this->bot($yandex, '5.255.253.1')->isVerified());
    }

    public function test_the_sync_command_stores_ranges_and_keeps_old_ones_on_failure(): void
    {
        $this->fakeOperatorFiles();

        $this->artisan('device:sync-bot-ranges', ['--only' => ['google-common-crawlers', 'GPTBot']])->assertSuccessful();

        $store = new RangeStore($this->rangesPath);
        $this->assertTrue($store->has('google-common-crawlers'));
        $this->assertTrue($store->has('openai-gptbot'));
        $this->assertFalse($store->has('anthropic-bots'));
        $this->assertSame('66.249.64.0/27', $store->match('google-common-crawlers', '66.249.64.1'));

        Http::swap(new Factory);
        Http::fake(['*' => Http::response('Down', 503)]);
        $this->artisan('device:sync-bot-ranges', ['--only' => ['openai-gptbot']])->assertFailed();

        $store->flush();
        $this->assertSame('132.196.86.0/24', $store->match('openai-gptbot', '132.196.86.1'));
    }

    public function test_the_sync_command_reports_unknown_sources(): void
    {
        $this->artisan('device:sync-bot-ranges', ['--only' => ['Nobody']])->assertFailed();
    }

    public function test_every_bot_points_at_known_sources(): void
    {
        foreach (Operators::BOTS as $bot => $method) {
            $this->assertTrue($method['sources'] !== [] || $method['dns'] !== [], $bot);
            foreach ($method['sources'] as $id) {
                $this->assertArrayHasKey($id, Operators::SOURCES, $bot);
            }
        }
    }

    public function test_the_request_macro_and_json(): void
    {
        $this->syncRanges();

        $this->withHeader('User-Agent', UserAgents::CLAUDEBOT)
            ->withServerVariables(['REMOTE_ADDR' => '216.73.216.40'])
            ->get('/verify')
            ->assertJson([
                'status' => 'verified',
                'verified' => true,
                'bot' => 'ClaudeBot',
                'operator' => 'Anthropic',
                'method' => 'ip-range',
                'matched' => '216.73.216.0/22',
            ]);
    }
}
