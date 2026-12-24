<?php

declare(strict_types=1);

namespace Ruvelo\Device\Console;

use Illuminate\Console\Command;
use Ruvelo\Device\Detector;

/**
 * Prints what one User-Agent is detected as, and which rule decided each part.
 */
final class ExplainCommand extends Command
{
    protected $signature = 'device:explain
        {user-agent : The User-Agent to explain}
        {--hint=* : A request header to send with it, as Name=value (Sec-CH-UA-Platform="Android")}
        {--json : Print JSON instead of text}';

    protected $description = 'Explain how a User-Agent is detected, and which rule matched at each step';

    public function handle(Detector $detector): int
    {
        $headers = [];
        foreach ((array) $this->option('hint') as $hint) {
            $parts = explode('=', (string) $hint, 2);

            if (count($parts) !== 2 || trim($parts[0]) === '') {
                $this->components->error("--hint={$hint} isn't Name=value.");

                return self::FAILURE;
            }

            $headers[trim($parts[0])] = $parts[1];
        }

        ['device' => $device, 'steps' => $steps] = $detector->explain((string) $this->argument('user-agent'), $headers);

        if ($this->option('json')) {
            $this->line((string) json_encode([
                'device' => $device->toArray(),
                'steps' => array_map(fn (array $step): array => ['step' => $step[0], 'detail' => $step[1]], $steps),
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

            return self::SUCCESS;
        }

        $this->newLine();
        foreach ([
            'Type' => $device->type->value.($device->isBot && $device->formFactor()->value !== 'unknown' ? " (a {$device->formFactor()->value} bot)" : ''),
            'Browser' => trim(($device->browser->name ?? 'none').' '.($device->browser->version ?? '')),
            'System' => trim(($device->os->name ?? 'none').' '.($device->os->version ?? '')),
            'Engine' => trim(($device->engine->name ?? 'none').' '.($device->engine->version ?? '')),
            'Brand and model' => trim(($device->brand ?? '').' '.($device->model ?? '')) ?: 'none',
            'Bot' => $device->isBot ? "{$device->botName} ({$device->botCategory?->value})" : 'no',
        ] as $label => $value) {
            $this->components->twoColumnDetail($label, $value);
        }

        $this->newLine();
        $this->line('  <options=bold>Why</>');
        foreach ($steps as [$step, $detail]) {
            $this->components->twoColumnDetail($step, $detail);
        }
        $this->newLine();

        return self::SUCCESS;
    }
}
