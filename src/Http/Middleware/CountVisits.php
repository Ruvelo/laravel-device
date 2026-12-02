<?php

declare(strict_types=1);

namespace Ruvelo\Device\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Ruvelo\Device\Detector;
use Ruvelo\Device\Insights\Insights;
use Symfony\Component\HttpFoundation\Response;

/**
 * Counts the request for Insights (humans, bots by category...), after the
 * response has been sent where the server allows it. Does nothing unless
 * device.insights.enabled is true.
 */
final class CountVisits
{
    public function __construct(
        private readonly Detector $detector,
        private readonly Insights $insights,
    ) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        if ($this->insights->enabled()) {
            $this->insights->record($this->detector->fromRequest($request), $request);
        }
    }
}
