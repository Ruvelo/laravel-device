<?php

declare(strict_types=1);

namespace Ruvelo\Device\Integrations\Pulse;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Support\Facades\View;
use Laravel\Pulse\Livewire\Card;
use Ruvelo\Device\Insights\Insights;

/**
 * A Laravel Pulse card with the Insights counters: humans and each kind of
 * bot over the dashboard's period (rounded up to whole days, since the
 * counters are daily). Only usable with laravel/pulse installed.
 *
 *     <livewire:device.insights cols="4" />
 */
final class InsightsCard extends Card
{
    public function render(): Renderable
    {
        $days = max(1, (int) ceil($this->periodAsInterval()->totalHours / 24));
        $insights = app(Insights::class);
        $report = $insights->report($days);

        return View::make('device::pulse.insights', [
            'report' => $report,
            'days' => $days,
            'enabled' => $insights->enabled(),
            'labels' => array_map(self::label(...), array_combine(array_keys($report->totals()), array_keys($report->totals()))),
        ]);
    }

    /**
     * Insights::label(), through the translator: "Search engine (verified)".
     */
    public static function label(string $bucket): string
    {
        if ($bucket === Insights::HUMAN || $bucket === Insights::UNKNOWN) {
            return (string) __($bucket === Insights::HUMAN ? 'device::pulse.humans' : 'device::pulse.unknown');
        }

        $category = Insights::category($bucket);

        if ($category === null) {
            return Insights::label($bucket);
        }

        $label = (string) __('device::pulse.categories.'.$category->value);
        $state = explode(':', $bucket)[2] ?? null;

        return match ($state) {
            null => $label,
            'verified', 'unverified' => (string) __('device::pulse.'.$state, ['label' => $label]),
            default => "{$label} ({$state})",
        };
    }
}
