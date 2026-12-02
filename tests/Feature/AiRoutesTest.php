<?php

declare(strict_types=1);

namespace Ruvelo\Device\Tests\Feature;

use Ruvelo\Device\Tests\TestCase;

final class AiRoutesTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);
        $app['config']->set('device.ai.routes', true);
        $app['config']->set('device.ai.policies.ai-crawler', 'block');
        $app['config']->set('app.name', 'Acme');
    }

    public function test_robots_txt_and_llms_txt_are_served(): void
    {
        $this->get('/robots.txt')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee("User-agent: GPTBot\n", false);

        $this->get('/llms.txt')->assertOk()->assertSee('# Acme', false);
    }
}
