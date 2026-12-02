<?php

declare(strict_types=1);

namespace Ruvelo\Device\Http\Middleware;

use Closure;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Request;
use Ruvelo\Device\Bots\AiPolicy;
use Ruvelo\Device\Bots\Bot;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

/**
 * Applies the device.ai rules: blocks (403) or throttles (429) bots by
 * category or name, and optionally blocks bots that fail verification.
 * With the default config every bot is allowed, so adding it changes nothing.
 */
final class ApplyAiRules
{
    public function __construct(private readonly RateLimiter $limiter) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $config = (array) config('device.ai', []);

        foreach ((array) ($config['except'] ?? []) as $pattern) {
            if (is_string($pattern) && $request->is($pattern)) {
                return $next($request);
            }
        }

        $bot = Bot::fromRequest($request);
        if (! $bot->isBot()) {
            return $next($request);
        }

        $decision = AiPolicy::fromConfig($config)->decide($bot);

        if ($decision['action'] === AiPolicy::BLOCK) {
            throw new AccessDeniedHttpException($decision['reason']);
        }

        if ($decision['action'] === AiPolicy::THROTTLE) {
            $key = 'device.ai:'.strtolower((string) $bot->name);
            $limit = $decision['limit'] ?? 60;

            if ($this->limiter->tooManyAttempts($key, $limit)) {
                $retryAfter = $this->limiter->availableIn($key);

                throw new TooManyRequestsHttpException($retryAfter, "Too many requests from {$bot->name}.");
            }

            $this->limiter->hit($key, 60);
        }

        return $next($request);
    }
}
