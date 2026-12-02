<?php

declare(strict_types=1);

namespace Ruvelo\Device\Bots;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Foundation\CachesRoutes;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;
use Ruvelo\Device\Console\RobotsCommand;
use Ruvelo\Device\Console\SyncBotRangesCommand;
use Ruvelo\Device\Http\Controllers\RobotsController;
use Ruvelo\Device\Http\Middleware\ApplyAiRules;

/**
 * Bot verification and AI crawler rules. Registered by DeviceServiceProvider;
 * kept apart so those features stay in one place.
 */
final class BotsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bindIf(DnsResolver::class, SystemDnsResolver::class);

        $this->app->singleton(RangeStore::class, function (Application $app): RangeStore {
            $path = $app->make('config')->get('device.bots.verification.ranges_path');

            return new RangeStore(is_string($path) && $path !== '' ? $path : $app->storagePath('app/device-bot-ranges.php'));
        });

        $this->app->singleton(BotVerifier::class, function (Application $app): BotVerifier {
            $config = $app->make('config');
            $useDns = (bool) $config->get('device.bots.verification.dns', false);
            $store = $config->get('device.bots.verification.dns_cache_store');

            return new BotVerifier(
                store: $app->make(RangeStore::class),
                dns: $app->make(DnsResolver::class),
                cache: $useDns ? $app->make('cache')->store(is_string($store) && $store !== '' ? $store : null) : null,
                useDns: $useDns,
                dnsTtl: (int) $config->get('device.bots.verification.dns_cache_ttl', 86400),
            );
        });

        $this->app->bind(RangeSyncer::class, fn (Application $app): RangeSyncer => new RangeSyncer(
            $app->make(RangeStore::class),
            (int) $app->make('config')->get('device.bots.verification.timeout', 15),
        ));
    }

    public function boot(): void
    {
        $this->app->make(Router::class)->aliasMiddleware('device.ai', ApplyAiRules::class);

        $config = $this->app->make('config');

        if ($config->get('device.request_macro', true) && ! Request::hasMacro('bot')) {
            Request::macro('bot', function (): Bot {
                /** @var Request $this */
                return Bot::fromRequest($this);
            });
        }

        if ($config->get('device.ai.routes', false) && ! ($this->app instanceof CachesRoutes && $this->app->routesAreCached())) {
            $router = $this->app->make(Router::class);
            $router->get('robots.txt', [RobotsController::class, 'robots'])->name('device.robots');
            $router->get('llms.txt', [RobotsController::class, 'llms'])->name('device.llms');
        }

        if ($this->app->runningInConsole()) {
            $this->commands([SyncBotRangesCommand::class, RobotsCommand::class]);
        }
    }
}
