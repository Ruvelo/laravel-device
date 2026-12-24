<?php

declare(strict_types=1);

namespace Ruvelo\Device\Tests\Unit;

use Illuminate\Filesystem\Filesystem;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Ruvelo\Device\Migration\AgentMigrator;
use Ruvelo\Device\Migration\Finding;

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

    public function test_it_points_out_is_calls_whose_answers_changed(): void
    {
        $root = sys_get_temp_dir().'/device-migrate-'.bin2hex(random_bytes(6));
        mkdir($root.'/app', 0777, true);
        file_put_contents($root.'/composer.json', '{}');
        file_put_contents($root.'/app/Checks.php', <<<'PHP'
            <?php

            use Jenssegers\Agent\Agent;

            function checks(Agent $agent, string $key): array
            {
                return [
                    $agent->is('Chrome') || $agent->isChrome(),
                    $agent->is("safari"),
                    $agent->is( 'Mozilla' ) || Agent::isMozilla(),
                    $agent->is('mobile') || $agent->is('desktop'),
                    $agent->isTV() && $agent->isWatch(),
                    $agent->is('bot'),
                    $agent->is('Firefox') || $agent->is('iPhone') || $agent->is('console') || $agent->isConsole(),
                    $agent->isMobile() || $agent->isRobot() || $agent->isTablet() || $agent->isPhone(),
                    $agent->is($key) || $agent->isset(),
                ];
            }

            PHP);

        try {
            $findings = (new AgentMigrator($root))->plan()->findings(Finding::BEHAVIOUR);
        } finally {
            (new Filesystem)->deleteDirectory($root);
        }

        $this->assertSame([
            [8, "is('Chrome') is false on Edge, Opera, Samsung Internet and Brave now; jenssegers/agent said true."],
            [8, 'isChrome() is false on Edge, Opera, Samsung Internet and Brave now; jenssegers/agent said true.'],
            [9, 'is("safari") is false on Chrome and other browsers that mention Safari in their User-Agent now.'],
            [10, "is('Mozilla') is true only for a browser named Mozilla now; jenssegers/agent said true for almost every User-Agent."],
            [10, 'isMozilla() is true only for a browser named Mozilla now; jenssegers/agent said true for almost every User-Agent.'],
            [11, "is('mobile') answers for the device type now; jenssegers/agent had no rule by that name, so it always said false."],
            [11, "is('desktop') answers for the device type now; jenssegers/agent had no rule by that name, so it always said false."],
            [12, 'isTV() is true for more TVs now (Samsung, LG, Fire TV, Android TV); jenssegers/agent only knew HbbTV and Sony\'s.'],
            [12, 'isWatch() answers for Wear OS and Galaxy Watch now; jenssegers/agent only knew the 2013 Galaxy Gear.'],
            [13, "is('bot') is true for more bots now (GPTBot, Applebot, DuckDuckBot...), from this package's bot list."],
        ], array_map(fn (Finding $finding): array => [$finding->line, $finding->message], $findings));
    }

    public function test_it_points_out_crawler_detect_and_methods_that_are_gone(): void
    {
        $root = sys_get_temp_dir().'/device-migrate-'.bin2hex(random_bytes(6));
        mkdir($root.'/app', 0777, true);
        file_put_contents($root.'/composer.json', '{}');
        file_put_contents($root.'/app/Legacy.php', <<<'PHP'
            <?php

            use Jenssegers\Agent\Agent;

            function legacy(Agent $agent): array
            {
                return [
                    $agent->getCrawlerDetect()->isCrawler(),
                    $agent->mobileGrade(),
                    $agent->setDetectionType('extended'),
                    Agent::getMobileDetectionRules(),
                    $agent->getMatchingRegex(),
                ];
            }

            PHP);

        try {
            $plan = (new AgentMigrator($root))->plan();
        } finally {
            (new Filesystem)->deleteDirectory($root);
        }

        $behaviour = array_map(fn (Finding $finding): int => $finding->line, $plan->findings(Finding::BEHAVIOUR));
        $manual = array_map(fn (Finding $finding): array => [$finding->line, strtok($finding->message, ' ')], $plan->findings(Finding::MANUAL));

        $this->assertSame([8], $behaviour);
        $this->assertSame([[9, 'mobileGrade()'], [10, 'setDetectionType()'], [11, 'getMobileDetectionRules()']], $manual);
    }
}
