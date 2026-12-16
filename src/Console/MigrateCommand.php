<?php

declare(strict_types=1);

namespace Ruvelo\Device\Console;

use Illuminate\Console\Command;
use Ruvelo\Device\Migration\AgentMigrator;
use Ruvelo\Device\Migration\Runner;

/**
 * Moves the app from jenssegers/agent. The same as vendor/bin/device-migrate,
 * which works too when the app can't boot without the old package.
 */
final class MigrateCommand extends Command
{
    protected $signature = 'device:migrate
        {--path=* : Only these files or directories, from the project root (default: everything but vendor, node_modules and storage)}
        {--dry-run : Show what would change, and write nothing}
        {--force : Rewrite without asking}';

    protected $description = 'Move this app from jenssegers/agent: rewrite its class names and point out the answers that changed';

    public function handle(): int
    {
        $paths = array_values(array_filter((array) $this->option('path'), fn (mixed $path): bool => is_string($path) && $path !== ''));

        return (new Runner(new AgentMigrator($this->laravel->basePath(), $paths)))
            ->run($this->input, $this->output, (bool) $this->option('dry-run'), (bool) $this->option('force'));
    }
}
