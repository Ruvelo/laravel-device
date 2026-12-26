<?php

declare(strict_types=1);

namespace Ruvelo\Device\Tests\Feature;

use Filament\Support\SupportServiceProvider;
use Filament\Widgets\WidgetsServiceProvider;
use Illuminate\Support\ServiceProvider;
use Laravel\Pulse\PulseServiceProvider;
use Livewire\Livewire;
use Livewire\LivewireServiceProvider;
use Ruvelo\Device\DeviceServiceProvider;
use Ruvelo\Device\ExtrasServiceProvider;
use Ruvelo\Device\Insights\Insights;
use Ruvelo\Device\Integrations\Filament\InsightsWidget;
use Ruvelo\Device\Integrations\Pulse\InsightsCard;
use Ruvelo\Device\Tests\TestCase;

/**
 * Render tests for the optional Pulse card and Filament widget. Skipped when
 * those packages aren't installed (they're dev dependencies here).
 */
final class IntegrationsTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return array_values(array_filter([
            class_exists(LivewireServiceProvider::class) ? LivewireServiceProvider::class : null,
            class_exists(PulseServiceProvider::class) ? PulseServiceProvider::class : null,
            class_exists(SupportServiceProvider::class) ? SupportServiceProvider::class : null,
            class_exists(WidgetsServiceProvider::class) ? WidgetsServiceProvider::class : null,
            DeviceServiceProvider::class,
        ]));
    }

    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('cache.default', 'array');
        $app['config']->set('device.insights.enabled', true);
    }

    public function test_the_pulse_card_renders_the_counters(): void
    {
        if (! class_exists(PulseServiceProvider::class)) {
            $this->markTestSkipped('laravel/pulse is not installed.');
        }

        app(Insights::class)->count('human', 1234);
        app(Insights::class)->count('bot:ai-crawler', 56);

        Livewire::test(InsightsCard::class)
            ->assertSee('Visitors')
            ->assertSee('1,234')
            ->assertSee('AI crawler')
            ->assertSee('56');
    }

    public function test_the_pulse_card_is_registered_under_its_livewire_name(): void
    {
        if (! class_exists(PulseServiceProvider::class)) {
            $this->markTestSkipped('laravel/pulse is not installed.');
        }

        $html = $this->app->make('blade.compiler')->render('<livewire:device.insights cols="4" />');

        $this->assertStringContainsString('Visitors', $html);
    }

    public function test_the_pulse_card_says_when_there_is_nothing(): void
    {
        if (! class_exists(PulseServiceProvider::class)) {
            $this->markTestSkipped('laravel/pulse is not installed.');
        }

        config()->set('device.insights.enabled', false);
        $this->app->forgetInstance(Insights::class);

        Livewire::test(InsightsCard::class)->assertSee('Insights are off');
    }

    public function test_the_pulse_card_can_be_translated(): void
    {
        if (! class_exists(PulseServiceProvider::class)) {
            $this->markTestSkipped('laravel/pulse is not installed.');
        }

        app(Insights::class)->count('human', 12);
        app(Insights::class)->count('bot:search:verified', 3);
        app('translator')->addLines([
            'pulse.title' => 'Visiteurs',
            'pulse.details' => ':count dernier jour|:count derniers jours',
            'pulse.humans' => 'Humains',
            'pulse.categories.search' => 'Moteur de recherche',
            'pulse.verified' => ':label (vérifié)',
        ], 'fr', 'device');
        app()->setLocale('fr');

        Livewire::test(InsightsCard::class)
            ->assertSee('Visiteurs')
            ->assertSee('1 dernier jour')
            ->assertSee('Humains')
            ->assertSee('Moteur de recherche (vérifié)')
            ->assertDontSee('Visitors');
    }

    public function test_the_pulse_card_labels_match_insights_in_english(): void
    {
        foreach (['human', 'unknown', 'bot:search', 'bot:ai-crawler:verified', 'bot:social:unverified', 'bot:other:odd', 'something-else'] as $bucket) {
            $this->assertSame(Insights::label($bucket), InsightsCard::label($bucket), $bucket);
        }
    }

    public function test_the_translations_can_be_published(): void
    {
        $paths = ServiceProvider::pathsToPublish(ExtrasServiceProvider::class, 'device-lang');

        $this->assertCount(1, $paths);
        $this->assertFileExists(array_key_first($paths).'/en/pulse.php');
    }

    public function test_the_filament_widget_renders_the_counters(): void
    {
        if (! class_exists(WidgetsServiceProvider::class)) {
            $this->markTestSkipped('filament/widgets is not installed.');
        }

        app(Insights::class)->count('human', 1234);
        app(Insights::class)->count('bot:search', 7);
        app(Insights::class)->count('bot:ai-search', 3);

        Livewire::test(InsightsWidget::class)
            ->assertSee('Visitors')
            ->assertSee('Humans')
            ->assertSee('1,234')
            ->assertSee('AI bots')
            ->assertSee('Search engines');
    }
}
