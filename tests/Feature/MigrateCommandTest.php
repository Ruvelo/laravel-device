<?php

declare(strict_types=1);

namespace Ruvelo\Device\Tests\Feature;

use Illuminate\Filesystem\Filesystem;
use Ruvelo\Device\Tests\TestCase;
use Symfony\Component\Process\Process;

final class MigrateCommandTest extends TestCase
{
    private string $project;

    private string $originalBasePath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->project = sys_get_temp_dir().'/device-migrate-'.bin2hex(random_bytes(6));
        $this->originalBasePath = $this->app->basePath();

        $this->write('composer.json', '{"require": {"laravel/framework": "^12.0"}}');

        $this->write('app/Http/Controllers/HomeController.php', <<<'PHP'
            <?php

            namespace App\Http\Controllers;

            use Jenssegers\Agent\Agent;

            class HomeController
            {
                public function __invoke(Agent $agent): string
                {
                    return $agent->isChrome() ? 'chrome' : (string) $agent->browser();
                }
            }

            PHP);

        $this->write('bootstrap/providers.php', <<<'PHP'
            <?php

            return [
                App\Providers\AppServiceProvider::class,
                Jenssegers\Agent\AgentServiceProvider::class,
            ];

            PHP);

        $this->write('config/app.php', <<<'PHP'
            <?php

            return [
                'aliases' => [
                    'Agent' => Jenssegers\Agent\Facades\Agent::class,
                ],
            ];

            PHP);

        $this->write('resources/views/welcome.blade.php', <<<'BLADE'
            @inject('agent', 'Jenssegers\Agent\Agent')
            @if (Agent::isDesktop())
                <p>{{ $agent->platform() }}</p>
            @endif

            BLADE);

        $this->write('app/Services/Crawlers.php', <<<'PHP'
            <?php

            namespace App\Services;

            use Jaybizzle\CrawlerDetect\CrawlerDetect;

            class Crawlers
            {
                public function legacy(): bool
                {
                    return (new \Mobile_Detect)->isMobile() || (new CrawlerDetect)->isCrawler();
                }
            }

            PHP);

        $this->write('app/Grouped.php', "<?php\n\nuse Jenssegers\\Agent\\{Agent, Facades\\Agent as AgentFacade};\n");
        $this->write('app/Untouched.php', "<?php\n\nfunction untouched(): bool\n{\n    return request()->device()->isChrome();\n}\n");
        $this->write('vendor/acme/package/src/Thing.php', "<?php\n\nuse Jenssegers\\Agent\\Agent;\n");
        $this->write('storage/framework/views/compiled.php', "<?php\n\nuse Jenssegers\\Agent\\Agent;\n");

        $this->app->setBasePath($this->project);
    }

    protected function tearDown(): void
    {
        $this->app->setBasePath($this->originalBasePath);
        (new Filesystem)->deleteDirectory($this->project);

        parent::tearDown();
    }

    public function test_it_rewrites_the_app_and_points_out_what_to_check(): void
    {
        // Laravel 12 credits each line of output to the first expectation it
        // contains: no expectation may be part of a later one, so this one
        // takes the "To rewrite" row (path, then dots), not the findings'
        // HomeController.php:11.
        $this->artisan('device:migrate --force')
            ->expectsOutputToContain('app/Http/Controllers/HomeController.php .')
            ->expectsOutputToContain('old service provider removed')
            ->expectsOutputToContain('app/Grouped.php:3')
            ->expectsOutputToContain('Still mentions Jenssegers\Agent')
            ->expectsOutputToContain('app/Services/Crawlers.php:5')
            ->expectsOutputToContain('composer require jaybizzle/crawler-detect')
            ->expectsOutputToContain('Mobile_Detect is Mobile Detect 2')
            ->expectsOutputToContain('app/Http/Controllers/HomeController.php:11')
            ->expectsOutputToContain('isChrome() is false on Edge')
            ->expectsOutputToContain('browser() names Samsung Internet')
            ->expectsOutputToContain('resources/views/welcome.blade.php:2')
            ->expectsOutputToContain('isDesktop() is false on TVs')
            ->expectsOutputToContain('Rewrote 4 files.')
            ->assertSuccessful();

        $this->assertStringContainsString('use Ruvelo\Device\Agent;', $this->read('app/Http/Controllers/HomeController.php'));
        $this->assertStringNotContainsString('Jenssegers', $this->read('bootstrap/providers.php'));
        $this->assertStringContainsString("'Agent' => Ruvelo\\Device\\Facades\\Agent::class", $this->read('config/app.php'));
        $this->assertStringContainsString("@inject('agent', 'Ruvelo\\Device\\Agent')", $this->read('resources/views/welcome.blade.php'));

        // Not ours to touch: dependencies, compiled views, and what it can't rewrite.
        $this->assertStringContainsString('Jenssegers', $this->read('vendor/acme/package/src/Thing.php'));
        $this->assertStringContainsString('Jenssegers', $this->read('storage/framework/views/compiled.php'));
        $this->assertStringContainsString('Jenssegers', $this->read('app/Grouped.php'));

        foreach (['app/Http/Controllers/HomeController.php', 'bootstrap/providers.php', 'config/app.php'] as $file) {
            $lint = new Process([PHP_BINARY, '-l', $this->project.'/'.$file]);
            $this->assertSame(0, $lint->run(), $lint->getOutput());
        }
    }

    public function test_it_only_checks_answers_in_files_that_use_the_agent(): void
    {
        $this->artisan('device:migrate --dry-run')
            ->doesntExpectOutputToContain('app/Untouched.php')
            ->assertSuccessful();
    }

    public function test_a_dry_run_writes_nothing(): void
    {
        $before = $this->read('app/Http/Controllers/HomeController.php');

        $this->artisan('device:migrate --dry-run')
            ->expectsOutputToContain('Would rewrite')
            ->expectsOutputToContain('Dry run: nothing written. Run it again without --dry-run to rewrite 4 files.')
            ->assertSuccessful();

        $this->assertSame($before, $this->read('app/Http/Controllers/HomeController.php'));
    }

    public function test_it_asks_first(): void
    {
        $before = $this->read('bootstrap/providers.php');

        $this->artisan('device:migrate')
            ->expectsConfirmation('Rewrite 4 files?', 'no')
            ->expectsOutputToContain('Nothing written.')
            ->assertSuccessful();

        $this->assertSame($before, $this->read('bootstrap/providers.php'));
    }

    public function test_without_an_answer_it_writes_nothing(): void
    {
        $before = $this->read('bootstrap/providers.php');

        $this->artisan('device:migrate --no-interaction')
            ->expectsOutputToContain('Nothing written: no one answered (no terminal, or --no-interaction). Run it again with --force to rewrite 4 files.')
            ->assertFailed();

        $this->assertSame($before, $this->read('bootstrap/providers.php'));
    }

    public function test_it_can_be_limited_to_some_paths(): void
    {
        $this->artisan('device:migrate --force --path=config --path=bootstrap/providers.php')
            ->expectsOutputToContain('Rewrote 2 files.')
            ->assertSuccessful();

        $this->assertStringContainsString('Jenssegers', $this->read('app/Http/Controllers/HomeController.php'));
        $this->assertStringNotContainsString('Jenssegers', $this->read('config/app.php'));
    }

    public function test_nothing_to_do(): void
    {
        $this->artisan('device:migrate --force --path=app/Untouched.php')
            ->expectsOutputToContain('Nothing here mentions jenssegers/agent')
            ->assertSuccessful();
    }

    public function test_it_says_nothing_of_crawler_detect_when_the_app_requires_it(): void
    {
        $this->write('composer.json', '{"require": {"jaybizzle/crawler-detect": "^1.3"}}');

        $this->artisan('device:migrate --dry-run --path=app/Services')
            ->doesntExpectOutputToContain('composer require jaybizzle/crawler-detect')
            ->expectsOutputToContain('Mobile_Detect is Mobile Detect 2')
            ->assertSuccessful();
    }

    public function test_the_bin_script_works_without_laravel(): void
    {
        $process = new Process([PHP_BINARY, dirname(__DIR__, 2).'/bin/device-migrate', '--force'], $this->project);
        $process->run();

        $this->assertSame(0, $process->getExitCode(), $process->getErrorOutput().$process->getOutput());
        $this->assertStringContainsString('Rewrote 4 files.', $process->getOutput());
        $this->assertStringNotContainsString('Jenssegers', $this->read('bootstrap/providers.php'));
    }

    public function test_the_bin_script_writes_nothing_without_a_terminal_unless_forced(): void
    {
        // No terminal and nothing on stdin: Symfony falls back to the
        // question's default, "yes", which must not count as an answer.
        $process = new Process([PHP_BINARY, dirname(__DIR__, 2).'/bin/device-migrate'], $this->project);
        $process->run();

        $this->assertSame(1, $process->getExitCode(), $process->getErrorOutput().$process->getOutput());
        $this->assertStringContainsString('Run it again with --force to rewrite 4 files.', $process->getOutput());
        $this->assertStringContainsString('Jenssegers', $this->read('bootstrap/providers.php'));
    }

    public function test_the_bin_script_takes_a_piped_answer(): void
    {
        $process = new Process([PHP_BINARY, dirname(__DIR__, 2).'/bin/device-migrate'], $this->project, input: "yes\n");
        $process->run();

        $this->assertSame(0, $process->getExitCode(), $process->getErrorOutput().$process->getOutput());
        $this->assertStringContainsString('Rewrote 4 files.', $process->getOutput());
    }

    public function test_the_bin_script_wants_the_project_root(): void
    {
        $process = new Process([PHP_BINARY, dirname(__DIR__, 2).'/bin/device-migrate'], $this->project.'/app');
        $process->run();

        $this->assertSame(1, $process->getExitCode());
        $this->assertStringContainsString("Run this from your project's root", $process->getOutput());
    }

    private function write(string $path, string $contents): void
    {
        $file = $this->project.'/'.$path;
        (new Filesystem)->ensureDirectoryExists(dirname($file));
        file_put_contents($file, $contents);
    }

    private function read(string $path): string
    {
        return (string) file_get_contents($this->project.'/'.$path);
    }
}
