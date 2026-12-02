<?php

declare(strict_types=1);

namespace Ruvelo\Device\Console;

use Illuminate\Console\Command;
use Ruvelo\Device\Bots\RobotsTxt;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Prints (or writes) robots.txt rules, or an llms.txt stub, from device.ai.
 */
final class RobotsCommand extends Command
{
    protected $signature = 'device:robots
        {--llms : The llms.txt stub instead of robots.txt}
        {--write : Write the file to public/ instead of printing it}
        {--path= : Where to write it (default: public/robots.txt or public/llms.txt)}
        {--force : Overwrite an existing file}';

    protected $description = 'Generate robots.txt rules (or an llms.txt stub) from the device.ai config';

    public function handle(): int
    {
        $llms = (bool) $this->option('llms');

        $content = $llms
            ? RobotsTxt::llms((array) config('device.ai.llms', []), (string) config('app.name', 'Laravel'), (string) config('app.url', 'http://localhost'))
            : RobotsTxt::fromConfig((array) config('device.ai', []))->render();

        if (! $this->option('write') && ! $this->option('path')) {
            $this->output->write($content, false, OutputInterface::OUTPUT_RAW);

            return self::SUCCESS;
        }

        $path = $this->option('path');
        $path = is_string($path) && $path !== '' ? $path : public_path($llms ? 'llms.txt' : 'robots.txt');

        if (is_file($path) && ! $this->option('force')) {
            $this->components->error("{$path} already exists. Use --force to overwrite it, or merge the printed rules by hand.");

            return self::FAILURE;
        }

        if (file_put_contents($path, $content) === false) {
            $this->components->error("Could not write {$path}.");

            return self::FAILURE;
        }

        $this->components->info("Wrote {$path}.");

        return self::SUCCESS;
    }
}
