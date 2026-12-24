<?php

declare(strict_types=1);

namespace Ruvelo\Device\Console;

use Illuminate\Console\Command;
use InvalidArgumentException;
use Ruvelo\Device\BotCategory;
use Ruvelo\Device\Bots\BotVerifier;
use Ruvelo\Device\Bots\DnsResolver;
use Ruvelo\Device\Bots\RangeStore;
use Ruvelo\Device\Detector;
use Ruvelo\Device\Logs\AccessLog;
use Ruvelo\Device\Logs\LogAnalysis;

/**
 * Reads an access log and says who the requests came from. Nothing is
 * stored, and no network call is made: claimed bots are checked against
 * the IP ranges `device:sync-bot-ranges` saved, if any, never by DNS.
 */
final class AnalyzeCommand extends Command
{
    protected $signature = 'device:analyze
        {path : The access log (.gz too)}
        {--format=combined : combined (nginx and Apache) or user-agents (one per line)}
        {--top=10 : How many bots, browsers and systems to list}
        {--json : Print JSON instead of tables}';

    protected $description = 'Read an access log and show how much of it is people, search engines, AI crawlers and other bots';

    private const LABELS = ['humans' => 'Humans', 'search' => 'Search engines', 'ai' => 'AI', 'other-bots' => 'Other bots', 'unknown' => 'Unknown'];

    public function handle(RangeStore $ranges): int
    {
        $top = filter_var($this->option('top'), FILTER_VALIDATE_INT);

        if ($top === false || $top < 1) {
            $this->components->error('--top must be a whole number from 1.');

            return self::FAILURE;
        }

        try {
            $log = new AccessLog((string) $this->argument('path'), (string) $this->option('format'));
            // No cache: a log's User-Agents shouldn't fill the app's cache.
            $detector = new Detector(maxLength: (int) config('device.max_length', 1000), useClientHints: false);
            $verifier = $ranges->all() === [] ? null : new BotVerifier($ranges, $this->laravel->make(DnsResolver::class));
            $analysis = new LogAnalysis($detector, $verifier);

            foreach ($log->requests() as $request) {
                $analysis->add($request['user_agent'] ?? null, $request['ip'] ?? null);
            }
        } catch (InvalidArgumentException $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        if ($this->option('json')) {
            $this->line((string) json_encode($analysis->toArray($top), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

            return self::SUCCESS;
        }

        if ($analysis->requests === 0) {
            $this->components->warn("No requests read from {$log->path}".($analysis->unreadable > 0 ? ": {$analysis->unreadable} lines aren't in the {$log->format} format." : '.'));

            return self::FAILURE;
        }

        $this->table(['Who', 'Requests', 'Share'], [
            ...array_map(fn (string $group): array => [self::LABELS[$group], number_format($analysis->groups[$group]), $this->percent($analysis, $analysis->groups[$group])], LogAnalysis::GROUPS),
            ['All', number_format($analysis->requests), '100.0%'],
        ]);

        $this->newLine();
        $this->line('  Shares are of all '.number_format($analysis->requests).' requests unless said otherwise.');
        $this->list('Bots by category', array_combine(
            array_map(fn (string $category): string => BotCategory::from($category)->label(), array_keys($array = LogAnalysis::top($analysis->categories, PHP_INT_MAX))),
            $array,
        ), $analysis);
        $this->list('AI crawlers and assistants', LogAnalysis::top($analysis->aiBots, $top), $analysis);
        $this->list('Bots', LogAnalysis::top($analysis->bots, $top), $analysis);
        $this->list('People\'s browsers (share of people)', LogAnalysis::top($analysis->browsers, $top), $analysis, $analysis->groups['humans']);
        $this->list('People\'s systems (share of people)', LogAnalysis::top($analysis->systems, $top), $analysis, $analysis->groups['humans']);

        $this->newLine();
        if ($verifier === null) {
            $this->line('  Claimed bots weren\'t checked: run php artisan device:sync-bot-ranges to check them against their operators\' IP ranges.');
        } else {
            $spoofed = $analysis->verification['spoofed'] ?? 0;
            $this->line(sprintf(
                '  Checked against the synced IP ranges: %s verified, %s not from their operator (%s). Bots verified only by DNS aren\'t checked.',
                number_format($analysis->verification['verified'] ?? 0),
                number_format($spoofed),
                $spoofed === 0 ? 'none' : implode(', ', array_map(fn (string $name, int $count): string => "{$name} {$count}", array_keys($bots = LogAnalysis::top($analysis->spoofed, $top)), $bots)),
            ));
        }

        if ($analysis->unreadable > 0) {
            $this->line('  '.($analysis->unreadable === 1 ? '1 line wasn\'t' : number_format($analysis->unreadable).' lines weren\'t')." in the {$log->format} format and ".($analysis->unreadable === 1 ? 'was' : 'were').' skipped.');
        }

        return self::SUCCESS;
    }

    /** @param  array<string, int>  $counts */
    private function list(string $title, array $counts, LogAnalysis $analysis, ?int $of = null): void
    {
        if ($counts === []) {
            return;
        }

        $this->newLine();
        $this->line("  <options=bold>{$title}</>");
        foreach ($counts as $name => $count) {
            $this->components->twoColumnDetail((string) $name, number_format($count).'  '.$this->percent($analysis, $count, $of));
        }
    }

    private function percent(LogAnalysis $analysis, int $count, ?int $of = null): string
    {
        return number_format($analysis->share($count, $of), 1).'%';
    }
}
