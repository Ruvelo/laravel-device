<?php

declare(strict_types=1);

namespace Ruvelo\Device\Http\Controllers;

use Illuminate\Http\Response;
use Ruvelo\Device\Bots\RobotsTxt;

/**
 * Serves /robots.txt and /llms.txt from the device.ai config, when
 * device.ai.routes is on. A file in public/ with the same name wins: the web
 * server answers before Laravel does.
 */
final class RobotsController
{
    public function robots(): Response
    {
        return $this->text(RobotsTxt::fromConfig((array) config('device.ai', []))->render());
    }

    public function llms(): Response
    {
        return $this->text(RobotsTxt::llms(
            (array) config('device.ai.llms', []),
            (string) config('app.name', 'Laravel'),
            (string) config('app.url', 'http://localhost'),
        ), 'text/markdown');
    }

    private function text(string $body, string $type = 'text/plain'): Response
    {
        return new Response($body, 200, ['Content-Type' => $type.'; charset=UTF-8']);
    }
}
