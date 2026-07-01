<?php

declare(strict_types=1);

namespace RelayStack\LaravelConduit\Providers;

use Illuminate\Broadcasting\BroadcastManager;
use Illuminate\Support\ServiceProvider;
use RelayStack\Conduit\UnixSocketTransport;
use RelayStack\LaravelConduit\Broadcasters\ConduitBroadcaster;

class ConduitServiceProvider extends ServiceProvider
{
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

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/conduit.php' => config_path('conduit.php'),
            ], 'conduit-config');
        }
    }
}
