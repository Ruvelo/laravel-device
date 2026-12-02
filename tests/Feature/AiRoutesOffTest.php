<?php

declare(strict_types=1);

namespace Ruvelo\Device\Tests\Feature;

use Ruvelo\Device\Tests\TestCase;

final class AiRoutesOffTest extends TestCase
{
    public function test_no_routes_are_registered_by_default(): void
    {
        $this->get('/robots.txt')->assertNotFound();
        $this->get('/llms.txt')->assertNotFound();
    }
}
