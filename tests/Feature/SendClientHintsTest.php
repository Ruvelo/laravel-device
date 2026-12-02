<?php

declare(strict_types=1);

namespace Ruvelo\Device\Tests\Feature;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;
use Orchestra\Testbench\Attributes\DefineEnvironment;
use Ruvelo\Device\Http\Middleware\RequestClientHints;
use Ruvelo\Device\Tests\TestCase;

final class SendClientHintsTest extends TestCase
{
    protected function defineRoutes($router): void
    {
        Route::middleware('web')->get('/page', fn () => 'ok');
    }

    public function test_accept_ch_is_not_sent_by_default(): void
    {
        $this->get('/page')->assertOk()->assertHeaderMissing('Accept-CH');
    }

    #[DefineEnvironment('sendHints')]
    public function test_the_send_option_adds_the_middleware_to_the_web_group(): void
    {
        $this->get('/page')->assertHeader('Accept-CH', 'Sec-CH-UA-Platform-Version, Sec-CH-UA-Arch');
    }

    public function test_apply_adds_the_headers_to_any_response(): void
    {
        $response = RequestClientHints::apply(new Response('ok'), ['Sec-CH-UA-Model'], ['Sec-CH-UA-Platform-Version']);

        $this->assertSame('Sec-CH-UA-Model, Sec-CH-UA-Platform-Version', $response->headers->get('Accept-CH'));
        $this->assertSame('Sec-CH-UA-Platform-Version', $response->headers->get('Critical-CH'));
        $this->assertNull(RequestClientHints::apply(new Response('ok'), [])->headers->get('Accept-CH'));
    }

    protected function sendHints($app): void
    {
        $app['config']->set('device.client_hints.send', true);
        $app['config']->set('device.client_hints.request', ['Sec-CH-UA-Platform-Version', 'Sec-CH-UA-Arch']);
    }
}
