<?php

declare(strict_types=1);

namespace Ruvelo\Device\Testing;

use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Ruvelo\Device\Agent;
use Ruvelo\Device\Device;

/**
 * For your own feature tests: make the next requests come from a given
 * device or bot.
 *
 *     use Ruvelo\Device\Testing\InteractsWithDevice;
 *
 *     $this->asDevice(UserAgents::IPHONE)->get('/')->assertSee('Get the app');
 *     $this->asBot('GPTBot')->get('/articles/1')->assertForbidden();
 *     $this->asDevice(UserAgents::CHROME_ANDROID, ['Sec-CH-UA-Mobile' => '?0'])->get('/');   // an Android tablet
 *
 * The headers go on every request the test makes from then on, and on the
 * current request too, so Device::fromRequest(), $request->device() and the
 * Agent facade answer for that device outside an HTTP call as well.
 *
 * @mixin TestCase
 */
trait InteractsWithDevice
{
    /**
     * @param  array<string, string>  $hints  Client Hints and other headers: ['Sec-CH-UA-Platform' => '"Windows"']
     */
    protected function asDevice(string $userAgent, array $hints = []): static
    {
        $headers = ['User-Agent' => $userAgent, ...$hints];

        $this->withHeaders($headers);

        $request = $this->app->make('request');
        if ($request instanceof Request) {
            foreach ($headers as $name => $value) {
                $request->headers->set($name, $value);
            }
        }

        // The Agent is made once per request: let the next one read the new headers.
        $this->app->forgetInstance(Agent::class);

        return $this;
    }

    /**
     * A bot by the name the package gives it: "GPTBot", "Googlebot", "ClaudeBot"...
     *
     * @throws InvalidArgumentException when no User-Agent at hand is detected as that bot
     */
    protected function asBot(string $name): static
    {
        $userAgent = UserAgents::bot($name);
        $detected = Device::fromUserAgent($userAgent)->botName;

        if ($detected === null || strcasecmp($detected, $name) !== 0) {
            throw new InvalidArgumentException("No User-Agent for a bot named {$name}: pass a real one to asDevice() instead.");
        }

        return $this->asDevice($userAgent);
    }
}
