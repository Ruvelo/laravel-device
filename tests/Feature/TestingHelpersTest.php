<?php

declare(strict_types=1);

namespace Ruvelo\Device\Tests\Feature;

use Illuminate\Support\Facades\Route;
use InvalidArgumentException;
use Ruvelo\Device\Agent;
use Ruvelo\Device\Device;
use Ruvelo\Device\Testing\InteractsWithDevice;
use Ruvelo\Device\Testing\UserAgents;
use Ruvelo\Device\Tests\TestCase;

final class TestingHelpersTest extends TestCase
{
    use InteractsWithDevice;

    protected function defineRoutes($router): void
    {
        Route::get('/who', fn () => [
            'type' => request()->device()->type->value,
            'bot' => request()->device()->botName,
            'agent' => app(Agent::class)->deviceType(),
        ]);
    }

    public function test_as_device(): void
    {
        $this->asDevice(UserAgents::IPHONE)->getJson('/who')->assertExactJson(['type' => 'phone', 'bot' => null, 'agent' => 'phone']);
        $this->getJson('/who')->assertJson(['type' => 'phone']);
    }

    public function test_as_device_with_client_hints(): void
    {
        $this->asDevice(UserAgents::CHROME_ANDROID, ['Sec-CH-UA-Mobile' => '?0', 'Sec-CH-UA-Platform' => '"Android"'])
            ->getJson('/who')
            ->assertJson(['type' => 'tablet']);
    }

    public function test_as_bot(): void
    {
        $this->asBot('GPTBot')->getJson('/who')->assertExactJson(['type' => 'bot', 'bot' => 'GPTBot', 'agent' => 'robot']);
        $this->asBot('googlebot')->getJson('/who')->assertJson(['bot' => 'Googlebot']);
        $this->asBot('Meta-ExternalAgent')->getJson('/who')->assertJson(['bot' => 'Meta-ExternalAgent']);
    }

    public function test_an_unknown_bot_name_is_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->asBot('Nonsense Fetcher');
    }

    public function test_outside_an_http_call_too(): void
    {
        $this->asDevice(UserAgents::IPAD);

        $this->assertSame('tablet', Device::fromRequest()->type->value);
        $this->assertTrue(app(Agent::class)->isTablet());

        $this->asDevice(UserAgents::FIREFOX_LINUX);
        $this->assertTrue(app(Agent::class)->isDesktop());
    }

    public function test_every_named_user_agent_is_what_its_name_says(): void
    {
        foreach (['Googlebot', 'Bingbot', 'GPTBot', 'ClaudeBot', 'Claude-User', 'ChatGPT-User', 'OAI-SearchBot', 'PerplexityBot', 'Applebot', 'Facebook', 'HeadlessChrome', 'curl'] as $name) {
            $this->assertSame($name, Device::fromUserAgent(UserAgents::bot($name))->botName, $name);
        }

        $this->assertSame('phone', Device::fromUserAgent(UserAgents::CHROME_IPHONE)->type->value);
        $this->assertSame('Instagram', Device::fromUserAgent(UserAgents::INSTAGRAM_IPHONE)->browser->name);
        $this->assertSame('phone', Device::fromUserAgent(UserAgents::FIREFOX_ANDROID)->type->value);
        $this->assertSame('phone', Device::fromUserAgent(UserAgents::GOOGLEBOT_SMARTPHONE)->formFactor()->value);
    }
}
