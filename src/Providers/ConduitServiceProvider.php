<?php

declare(strict_types=1);

namespace RelayStacks\LaravelConduit\Providers;

use Illuminate\Broadcasting\BroadcastManager;
use Illuminate\Support\ServiceProvider;
use RelayStacks\Conduit\UnixSocketTransport;
use RelayStacks\LaravelConduit\Broadcasters\ConduitBroadcaster;

/**
 * Registers the "conduit" broadcast driver with Laravel's BroadcastManager.
 *
 * Auto-discovered via the extra.laravel.providers key in composer.json.
 */
class ConduitServiceProvider extends ServiceProvider
{
    /**
     * Merge default config and register the conduit broadcast driver.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../config/conduit.php',
            'conduit',
        );

        $this->callAfterResolving(BroadcastManager::class, function (BroadcastManager $manager): void {
            $manager->extend('conduit', function ($app, array $config): ConduitBroadcaster {
                $transport = new UnixSocketTransport(
                    socketPath: $config['socket_path'] ?? config('conduit.socket_path'),
                    timeout:   (int) $config['timeout']     ?? (int) config('conduit.timeout', 2),
                    secret:     $config['secret']      ?? config('conduit.secret'),
                );

                return new ConduitBroadcaster($transport);
            });
        });
    }

    /**
     * Publish the conduit config file (tag: conduit-config).
     */
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/conduit.php' => config_path('conduit.php'),
            ], 'conduit-config');
        }
    }
}
