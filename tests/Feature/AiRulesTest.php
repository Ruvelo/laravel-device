<?php

declare(strict_types=1);

namespace Ruvelo\Device\Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;
use Ruvelo\Device\BotCategory;
use Ruvelo\Device\Bots\AiPolicy;
use Ruvelo\Device\Bots\RobotsTxt;
use Ruvelo\Device\Testing\UserAgents;
use Ruvelo\Device\Tests\Concerns\FakesBotRanges;
use Ruvelo\Device\Tests\TestCase;

final class AiRulesTest extends TestCase
{
    use FakesBotRanges;

    private const PERPLEXITY_USER = 'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; Perplexity-User/1.0; +https://perplexity.ai/perplexity-user)';

    private const OAI_SEARCHBOT = 'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko); compatible; OAI-SearchBot/1.0; +https://openai.com/searchbot';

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
        Route::middleware('device.ai')->group(function (): void {
            Route::get('/page', fn () => 'ok');
            Route::get('/robots.txt', fn () => 'rules');
        });
    }

    private function asBot(string $userAgent, string $ip = '203.0.113.50'): static
    {
        return $this->withHeader('User-Agent', $userAgent)->withServerVariables(['REMOTE_ADDR' => $ip]);
    }

    public function test_the_default_config_changes_nothing(): void
    {
        foreach ([UserAgents::GPTBOT, UserAgents::CLAUDEBOT, UserAgents::CHATGPT_USER, UserAgents::GOOGLEBOT, UserAgents::CURL, UserAgents::IPHONE] as $userAgent) {
            $this->asBot($userAgent)->get('/page')->assertOk();
        }
    }

    public function test_a_blocked_category_gets_a_403(): void
    {
        config()->set('device.ai.policies.ai-crawler', 'block');

        $this->asBot(UserAgents::GPTBOT)->get('/page')->assertForbidden();
        $this->asBot(UserAgents::CLAUDEBOT)->get('/page')->assertForbidden();
        $this->asBot(UserAgents::CHATGPT_USER)->get('/page')->assertOk();
        $this->asBot(UserAgents::GOOGLEBOT)->get('/page')->assertOk();
        $this->asBot(UserAgents::IPHONE)->get('/page')->assertOk();
    }

    public function test_blocked_bots_can_still_read_robots_txt(): void
    {
        config()->set('device.ai.policies.ai-crawler', 'block');

        $this->asBot(UserAgents::GPTBOT)->get('/robots.txt')->assertOk();
    }

    public function test_a_bot_override_wins_over_its_category(): void
    {
        config()->set('device.ai.policies.ai-crawler', 'block');
        config()->set('device.ai.bots', ['claudebot' => 'allow', 'ChatGPT-User' => 'block']);

        $this->asBot(UserAgents::GPTBOT)->get('/page')->assertForbidden();
        $this->asBot(UserAgents::CLAUDEBOT)->get('/page')->assertOk();
        $this->asBot(UserAgents::CHATGPT_USER)->get('/page')->assertForbidden();
    }

    public function test_others_covers_the_categories_not_listed(): void
    {
        config()->set('device.ai.policies.others', 'block');

        $this->asBot(UserAgents::CURL)->get('/page')->assertForbidden();
        $this->asBot(UserAgents::GPTBOT)->get('/page')->assertOk();
        $this->asBot(UserAgents::GOOGLEBOT)->get('/page')->assertOk();
    }

    public function test_throttle_limits_each_bot_separately(): void
    {
        config()->set('device.ai.policies.ai-assistant', 'throttle:2');

        $this->asBot(UserAgents::CHATGPT_USER)->get('/page')->assertOk();
        $this->asBot(UserAgents::CHATGPT_USER)->get('/page')->assertOk();
        $this->asBot(UserAgents::CHATGPT_USER)->get('/page')->assertStatus(429)->assertHeader('Retry-After');

        $this->asBot(self::PERPLEXITY_USER)->get('/page')->assertOk();
    }

    public function test_throttle_uses_the_default_limit(): void
    {
        config()->set('device.ai.policies.ai-search', 'throttle');
        config()->set('device.ai.throttle', 1);

        $this->asBot(self::OAI_SEARCHBOT)->get('/page')->assertOk();
        $this->asBot(self::OAI_SEARCHBOT)->get('/page')->assertStatus(429);
    }

    public function test_only_verified_blocks_a_spoofed_bot_and_lets_the_real_one_in(): void
    {
        $this->syncRanges();
        config()->set('device.ai.only_verified', ['ai-crawler', 'search']);

        $this->asBot(UserAgents::GPTBOT, '132.196.86.10')->get('/page')->assertOk();
        $this->asBot(UserAgents::GPTBOT, '203.0.113.50')->get('/page')->assertForbidden();
        $this->asBot(UserAgents::GOOGLEBOT, '66.249.64.1')->get('/page')->assertOk();
        $this->asBot(UserAgents::GOOGLEBOT, '203.0.113.50')->get('/page')->assertForbidden();

        // Not in the list: a spoofed ChatGPT-User passes.
        $this->asBot(UserAgents::CHATGPT_USER, '203.0.113.50')->get('/page')->assertOk();
    }

    public function test_only_verified_lets_unverifiable_bots_through(): void
    {
        $this->syncRanges();
        config()->set('device.ai.only_verified', true);

        $meta = 'meta-externalagent/1.1 (+https://developers.facebook.com/docs/sharing/webmasters/crawler)';
        $this->asBot($meta)->get('/page')->assertOk();
    }

    public function test_only_verified_does_nothing_before_the_ranges_are_synced(): void
    {
        config()->set('device.ai.only_verified', true);

        $this->asBot(UserAgents::GOOGLEBOT)->get('/page')->assertOk();
    }

    public function test_policies_are_case_insensitive_and_unknown_ones_allow(): void
    {
        $policy = new AiPolicy(['ai-crawler' => 'BLOCK', 'search' => 'nonsense'], [], false, 60);

        $this->assertSame(['block', null], $policy->policyFor('GPTBot', BotCategory::AiCrawler));
        $this->assertSame(['allow', null], $policy->policyFor('Googlebot', BotCategory::Search));
        $this->assertSame(['throttle', 5], (new AiPolicy(['ai-search' => 'throttle:5']))->policyFor('X', BotCategory::AiSearch));
    }

    public function test_robots_txt_allows_everything_by_default(): void
    {
        $robots = RobotsTxt::fromConfig((array) config('device.ai'))->render();

        $this->assertSame("# Generated by ruvelo/laravel-device from config/device.php (device.ai).\n\nUser-agent: *\nDisallow:\n", $robots);
    }

    public function test_robots_txt_can_carry_a_content_signal(): void
    {
        config()->set('device.ai.robots.content_signal', ['search' => true, 'ai-input' => 'yes', 'ai-train' => false, 'bad key' => true, 'other' => 'maybe']);

        $robots = RobotsTxt::fromConfig((array) config('device.ai'))->render();

        $this->assertStringContainsString("User-agent: *\nContent-Signal: search=yes, ai-input=yes, ai-train=no\nDisallow:\n", $robots);

        config()->set('device.ai.robots.content_signal', "ai-train=no\nDisallow: /");
        $this->assertStringContainsString("Content-Signal: ai-train=no Disallow: /\n", RobotsTxt::fromConfig((array) config('device.ai'))->render());

        config()->set('device.ai.robots.content_signal', []);
        $this->assertStringNotContainsString('Content-Signal', RobotsTxt::fromConfig((array) config('device.ai'))->render());
    }

    public function test_robots_txt_names_the_blocked_bots_with_their_documented_tokens(): void
    {
        config()->set('device.ai.policies.ai-crawler', 'block');
        config()->set('device.ai.bots', ['ClaudeBot' => 'allow', 'Bingbot' => 'block', 'Claude-Agent' => 'block', 'SomeNewBot' => 'block']);
        config()->set('device.ai.robots', ['disallow' => ['/admin'], 'sitemap' => 'https://example.com/sitemap.xml']);

        $robots = RobotsTxt::fromConfig((array) config('device.ai'))->render();

        $this->assertStringContainsString("# AI crawler (ai-crawler)\nUser-agent: GPTBot\n", $robots);
        $this->assertStringContainsString("User-agent: Google-Extended\n", $robots);
        $this->assertStringContainsString("User-agent: Applebot-Extended\n", $robots);
        $this->assertStringContainsString("User-agent: CCBot\n", $robots);
        $this->assertStringContainsString("user-agent: meta-externalagent\n", strtolower($robots));
        $this->assertStringNotContainsString('ClaudeBot', $robots);
        $this->assertStringContainsString("# Search engine (search)\nUser-agent: bingbot\nDisallow: /\n", $robots);
        $this->assertStringNotContainsString('Claude-Agent', $robots); // robots.txt doesn't apply to it
        $this->assertStringContainsString("# Named in device.ai.bots\nUser-agent: SomeNewBot\nDisallow: /\n", $robots);
        $this->assertStringContainsString("User-agent: *\nDisallow: /admin\n\nSitemap: https://example.com/sitemap.xml\n", $robots);
        $this->assertStringNotContainsString('Googlebot', $robots);
        $this->assertStringNotContainsString('curl', $robots);
    }

    public function test_throttled_and_allowed_bots_are_not_in_robots_txt(): void
    {
        config()->set('device.ai.policies.ai-assistant', 'throttle');

        $robots = RobotsTxt::fromConfig((array) config('device.ai'))->render();

        $this->assertStringNotContainsString('ChatGPT-User', $robots);
    }

    public function test_the_robots_command_prints_and_writes(): void
    {
        config()->set('device.ai.policies.ai-crawler', 'block');

        $this->artisan('device:robots')->expectsOutputToContain('User-agent: GPTBot')->assertSuccessful();

        $path = sys_get_temp_dir().'/device-robots-'.bin2hex(random_bytes(4)).'.txt';
        try {
            $this->artisan('device:robots', ['--path' => $path])->assertSuccessful();
            $this->assertStringContainsString("User-agent: GPTBot\n", (string) file_get_contents($path));

            $this->artisan('device:robots', ['--path' => $path])->assertFailed();
            $this->artisan('device:robots', ['--path' => $path, '--force' => true])->assertSuccessful();
        } finally {
            @unlink($path);
        }
    }

    public function test_the_llms_stub(): void
    {
        config()->set('app.name', 'Acme');
        config()->set('app.url', 'https://acme.test');

        // One write holds both lines; before Laravel 12.x's later releases each
        // expectsOutputToContain() used up a whole write, so read the output instead.
        $this->assertSame(0, Artisan::call('device:robots', ['--llms' => true]));
        $output = Artisan::output();
        $this->assertStringContainsString('# Acme', $output);
        $this->assertStringContainsString('- [Home](https://acme.test/)', $output);

        $llms = RobotsTxt::llms([
            'title' => 'Acme docs',
            'description' => 'Widgets, explained.',
            'sections' => ['Docs' => [['title' => 'Guide', 'url' => 'https://acme.test/guide', 'description' => 'Start here']]],
        ], 'Acme', 'https://acme.test');

        $this->assertSame("# Acme docs\n\n> Widgets, explained.\n\n## Docs\n\n- [Guide](https://acme.test/guide): Start here\n", $llms);
    }
}
