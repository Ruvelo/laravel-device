<?php

declare(strict_types=1);

namespace Ruvelo\Device;

use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Http\Kernel as HttpKernelContract;
use Illuminate\Foundation\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;
use Laravel\Pulse\Livewire\Card;
use Ruvelo\Device\Bots\BotVerifier;
use Ruvelo\Device\Console\AnalyzeCommand;
use Ruvelo\Device\Console\ExplainCommand;
use Ruvelo\Device\Console\MigrateCommand;
use Ruvelo\Device\Console\ReportCommand;
use Ruvelo\Device\Console\UpdateBotListCommand;
use Ruvelo\Device\Detection\BotList;
use Ruvelo\Device\Http\Middleware\CountVisits;
use Ruvelo\Device\Http\Middleware\RequestClientHints;
use Ruvelo\Device\Insights\Insights;
use Ruvelo\Device\Insights\Stores\CacheStore;
use Ruvelo\Device\Insights\Stores\DatabaseStore;
use Ruvelo\Device\Integrations\Pulse\InsightsCard;

/**
 * Wires the opt-in features: sending Accept-CH from the web group, Insights
 * (counters, middleware, report command, Pulse card) and bot list updates.
 * Registered by DeviceServiceProvider; nothing here changes behaviour unless
 * its config switch is on.
 *
 * @internal
 */
final class ExtrasServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Insights::class, function (Application $app): Insights {
            $config = $app->make('config');
            $keepDays = (int) $config->get('device.insights.keep_days', 90);

            return new Insights(
                store: function () use ($app, $config, $keepDays) {
                    if ($config->get('device.insights.driver', 'cache') === 'database') {
                        $connection = $config->get('device.insights.connection');

                        return new DatabaseStore(
                            $app->make('db')->connection(is_string($connection) && $connection !== '' ? $connection : null),
                            (string) $config->get('device.insights.table', 'device_insights'),
                            $keepDays,
                        );
                    }

                    $store = $config->get('device.insights.cache_store');

                    return new CacheStore($app->make('cache')->store(is_string($store) && $store !== '' ? $store : null), $keepDays);
                },
                enabled: (bool) $config->get('device.insights.enabled', false),
                sampleRate: (float) $config->get('device.insights.sample_rate', 1.0),
                // Bot verification answers null (no split) until ranges are synced or DNS is on.
                verifier: $config->get('device.insights.verify_bots', true)
                    ? fn (Device $device, ?Request $request): ?bool => $request === null
                        ? null
                        : $app->make(BotVerifier::class)->verify($device->botName, $request->ip())->isVerified()
                    : null,
            );
        });
    }

    public function boot(): void
    {
        /** @var Config $config */
        $config = $this->app->make('config');
        $router = $this->app->make(Router::class);

        $path = $config->get('device.bot_list.path');
        BotList::usePath(is_string($path) && $path !== '' ? $path : null);

        $router->aliasMiddleware('device.insights', CountVisits::class);

        if ($config->get('device.client_hints.send', false)) {
            $this->appendToGroup($router, 'web', RequestClientHints::class);
        }

        if ($config->get('device.insights.enabled', false)) {
            foreach ((array) $config->get('device.insights.middleware_groups', ['web']) as $group) {
                if (is_string($group) && $group !== '') {
                    $this->appendToGroup($router, $group, CountVisits::class);
                }
            }
        }

        $this->loadViewsFrom(__DIR__.'/../resources/views', 'device');
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'device');

        if ($this->app->runningInConsole()) {
            $this->commands([ReportCommand::class, UpdateBotListCommand::class, MigrateCommand::class, ExplainCommand::class, AnalyzeCommand::class]);

            $this->publishes([
                __DIR__.'/../database/migrations/create_device_insights_table.php.stub' => $this->app->databasePath('migrations/'.date('Y_m_d_His').'_create_device_insights_table.php'),
            ], 'device-migrations');

            $this->publishes([
                __DIR__.'/../lang' => $this->app->langPath('vendor/device'),
            ], 'device-lang');
        }

        // Only with laravel/pulse installed, and once Livewire is in use (as Pulse
        // registers its own cards): <livewire:device.insights cols="4" />.
        if (class_exists(Card::class)) {
            $this->callAfterResolving('livewire', function (object $livewire): void {
                if (method_exists($livewire, 'component')) {
                    $livewire->component('device.insights', InsightsCard::class);
                }
            });
        }
    }

    /**
     * Through the HTTP kernel when it has the group, since the kernel copies
     * its groups over the router's whenever they change.
     */
    private function appendToGroup(Router $router, string $group, string $middleware): void
    {
        $kernel = $this->app->bound(HttpKernelContract::class) ? $this->app->make(HttpKernelContract::class) : null;

        if ($kernel instanceof HttpKernel && array_key_exists($group, $kernel->getMiddlewareGroups())) {
            $kernel->appendMiddlewareToGroup($group, $middleware);

            return;
        }

        $router->pushMiddlewareToGroup($group, $middleware);
    }
}
