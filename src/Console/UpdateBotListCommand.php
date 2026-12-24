<?php

declare(strict_types=1);

namespace Ruvelo\Device\Console;

use Illuminate\Console\Command;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Http\Client\Factory as Http;
use Ruvelo\Device\Detection\BotList;
use Ruvelo\Device\Detector;
use Ruvelo\Device\Exceptions\InvalidBotList;
use Throwable;

/**
 * Downloads the bot list published from the package's repository, so new
 * crawlers are recognised between releases. Never runs on its own: schedule
 * it if you want it (daily is plenty).
 *
 * The file is checked against its published SHA-256 checksum, validated rule
 * by rule, tried on well-known User-Agents, and only then written, atomically.
 * Anything wrong leaves the current list in place.
 */
final class UpdateBotListCommand extends Command
{
    protected $signature = 'device:update
        {--url= : Download from this URL instead of the configured one}
        {--force : Store the download even if it is not newer than the list in use}
        {--status : Only show which list is in use}
        {--reset : Delete the downloaded list and go back to the built-in one}';

    protected $description = 'Download the latest bot list (new crawlers between package releases)';

    public function handle(Config $config, Http $http, Detector $detector): int
    {
        $path = BotList::path();

        if ($this->option('status')) {
            return $this->status();
        }

        if ($path === null) {
            $this->components->error('Downloaded bot lists are turned off (device.bot_list.path is null).');

            return self::FAILURE;
        }

        if ($this->option('reset')) {
            if (is_file($path)) {
                @unlink($path);
            }
            $this->forget($detector);
            $this->components->info('Using the built-in bot list, version '.BotList::BUILT_IN_VERSION.'.');

            return self::SUCCESS;
        }

        $url = $this->option('url');
        $url = is_string($url) && $url !== '' ? $url : (string) $config->get('device.bot_list.url', '');

        if (! str_starts_with($url, 'https://')) {
            $this->components->error('The bot list URL must be https://. Got: "'.$url.'".');

            return self::FAILURE;
        }

        try {
            $list = $this->download($http, $url, (int) $config->get('device.bot_list.timeout', 10));
        } catch (Throwable $e) {
            $this->components->error('Update failed, keeping version '.BotList::active()->version.'. '.$e->getMessage());

            return self::FAILURE;
        }

        $current = BotList::active();

        if (! $list->isNewerThan($current) && ! $this->option('force')) {
            $this->components->info("Already up to date: version {$current->version} ({$current->source}).");

            return self::SUCCESS;
        }

        if (! $this->store($path, $list)) {
            $this->components->error("Couldn't write {$path}. Keeping version {$current->version}.");

            return self::FAILURE;
        }

        $this->forget($detector);

        $this->components->info(sprintf('Stored bot list version %s (%d rules) in %s.', $list->version, count($list->rules), $path));

        if ($list->skipped > 0) {
            $this->components->warn("{$list->skipped} rules use a category this version of the package doesn't know; they were skipped. Update the package to use them.");
        }

        if (! $list->isNewerThan(BotList::builtIn())) {
            $this->components->warn('The built-in list (version '.BotList::BUILT_IN_VERSION.') is as new or newer, so it stays in use.');
        }

        return self::SUCCESS;
    }

    /** @throws InvalidBotList */
    private function download(Http $http, string $url, int $timeout): BotList
    {
        $client = fn () => $http->timeout(max(1, $timeout))->accept('application/json')->withUserAgent('ruvelo/laravel-device');

        $response = $client()->get($url);
        if (! $response->successful()) {
            throw InvalidBotList::because("{$url} answered HTTP {$response->status()}.");
        }

        $body = $response->body();
        if (strlen($body) > BotList::MAX_BYTES) {
            throw InvalidBotList::because('the download is larger than '.(BotList::MAX_BYTES / 1024).' KB.');
        }

        $checksum = $client()->get($url.'.sha256');
        if (! $checksum->successful()) {
            throw InvalidBotList::because("its checksum ({$url}.sha256) answered HTTP {$checksum->status()}.");
        }

        $expected = strtolower(strtok(trim($checksum->body()), " \t\n") ?: '');
        if (! preg_match('/^[0-9a-f]{64}$/', $expected) || ! hash_equals($expected, hash('sha256', $body))) {
            throw InvalidBotList::because("the download doesn't match its SHA-256 checksum.");
        }

        return BotList::fromJson($body, $url);
    }

    private function store(string $path, BotList $list): bool
    {
        $directory = dirname($path);
        if (! is_dir($directory) && ! @mkdir($directory, 0755, true) && ! is_dir($directory)) {
            return false;
        }

        // Write next to the target, then rename: readers never see half a file.
        $temporary = $path.'.'.bin2hex(random_bytes(4)).'.tmp';
        if (@file_put_contents($temporary, $list->toJson()) === false) {
            return false;
        }

        if (! @rename($temporary, $path)) {
            @unlink($temporary);

            return false;
        }

        return true;
    }

    private function status(): int
    {
        $active = BotList::active();
        $stored = BotList::stored();

        $this->components->twoColumnDetail('In use', "{$active->version} ({$active->source}, ".count($active->rules).' rules)');
        $this->components->twoColumnDetail('Built in', BotList::BUILT_IN_VERSION);
        $this->components->twoColumnDetail('Downloaded', $stored !== null ? $stored->version : (BotList::path() === null ? 'turned off' : (BotList::refusal() !== null ? 'refused' : 'none')));

        if (BotList::refusal() !== null) {
            $this->components->warn((string) BotList::refusal());
        }

        return self::SUCCESS;
    }

    private function forget(Detector $detector): void
    {
        BotList::flush();
        $detector->flush();
    }
}
