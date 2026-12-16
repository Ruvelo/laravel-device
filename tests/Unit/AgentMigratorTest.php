<?php

declare(strict_types=1);

namespace Ruvelo\Device\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Ruvelo\Device\Migration\AgentMigrator;

final class AgentMigratorTest extends TestCase
{
    /** @return iterable<string, array{string, string}> */
    public static function rewrites(): iterable
    {
        yield 'class import' => ["use Jenssegers\\Agent\\Agent;\n", "use Ruvelo\\Device\\Agent;\n"];
        yield 'facade import' => ["use Jenssegers\\Agent\\Facades\\Agent;\n", "use Ruvelo\\Device\\Facades\\Agent;\n"];
        yield 'aliased import' => ["use Jenssegers\\Agent\\Agent as UserAgent;\n", "use Ruvelo\\Device\\Agent as UserAgent;\n"];
        yield 'fully qualified' => ['$agent = new \\Jenssegers\\Agent\\Agent();', '$agent = new \\Ruvelo\\Device\\Agent();'];
        yield 'docblock' => ['/** @var \\Jenssegers\\Agent\\Agent $agent */', '/** @var \\Ruvelo\\Device\\Agent $agent */'];
        yield 'config alias' => ["'Agent' => Jenssegers\\Agent\\Facades\\Agent::class,", "'Agent' => Ruvelo\\Device\\Facades\\Agent::class,"];
        yield 'escaped in a string' => ['"Jenssegers\\\\Agent\\\\Agent"', '"Ruvelo\\\\Device\\\\Agent"'];
        yield 'Blade inject' => ["@inject('agent', 'Jenssegers\\Agent\\Agent')", "@inject('agent', 'Ruvelo\\Device\\Agent')"];
        yield 'lower case' => ['use jenssegers\\agent\\Agent;', 'use Ruvelo\\Device\\Agent;'];
        yield 'provider in code' => ['$this->app->register(\\Jenssegers\\Agent\\AgentServiceProvider::class);', '$this->app->register(\\Ruvelo\\Device\\DeviceServiceProvider::class);'];
    }

    #[DataProvider('rewrites')]
    public function test_it_rewrites_class_names(string $before, string $after): void
    {
        [$contents, $references] = AgentMigrator::rewrite($before);

        $this->assertSame($after, $contents);
        $this->assertSame(1, $references);
    }

    public function test_it_removes_the_provider_from_provider_lists(): void
    {
        $before = <<<'PHP'
            <?php

            return [
                App\Providers\AppServiceProvider::class,
                Jenssegers\Agent\AgentServiceProvider::class,
                \Jenssegers\Agent\AgentServiceProvider::class, // user agents
                'Jenssegers\Agent\AgentServiceProvider',
                App\Providers\RouteServiceProvider::class
            ];

            PHP;

        $after = <<<'PHP'
            <?php

            return [
                App\Providers\AppServiceProvider::class,
                App\Providers\RouteServiceProvider::class
            ];

            PHP;

        [$contents, $references, $providers] = AgentMigrator::rewrite($before);

        $this->assertSame($after, $contents);
        $this->assertSame(0, $references);
        $this->assertSame(3, $providers);
    }

    public function test_it_removes_an_import_made_twice(): void
    {
        $before = "<?php\n\nuse Jenssegers\\Agent\\Agent;\nuse Ruvelo\\Device\\Agent;\nuse Ruvelo\\Device\\Agent as Other;\n";

        [$contents] = AgentMigrator::rewrite($before);

        $this->assertSame("<?php\n\nuse Ruvelo\\Device\\Agent;\nuse Ruvelo\\Device\\Agent as Other;\n", $contents);
    }

    public function test_it_leaves_other_names_alone(): void
    {
        $contents = "use Jenssegers\\Agent\\Agents;\nuse Jenssegers\\Date\\Date;\n// composer require jenssegers/agent\nuse Jenssegers\\Agent\\{Agent, Facades\\Agent as AgentFacade};\n";

        $this->assertSame([$contents, 0, 0], AgentMigrator::rewrite($contents));
    }

    public function test_it_keeps_windows_line_endings(): void
    {
        [$contents, , $providers] = AgentMigrator::rewrite("return [\r\n    Jenssegers\\Agent\\AgentServiceProvider::class,\r\n    A::class,\r\n];\r\n");

        $this->assertSame("return [\r\n    A::class,\r\n];\r\n", $contents);
        $this->assertSame(1, $providers);
    }
}
