<?php

namespace PrestaSafe\EnvBridge;

use Illuminate\Support\ServiceProvider;
use PrestaSafe\EnvBridge\Commands\CloneCommand;
use PrestaSafe\EnvBridge\Commands\DeleteCommand;
use PrestaSafe\EnvBridge\Commands\InfoCommand;
use PrestaSafe\EnvBridge\Commands\InitCommand;
use PrestaSafe\EnvBridge\Commands\ListCommand;
use PrestaSafe\EnvBridge\Commands\LoginCommand;
use PrestaSafe\EnvBridge\Commands\PullCommand;
use PrestaSafe\EnvBridge\Commands\PushCommand;
use PrestaSafe\EnvBridge\Commands\RenameCommand;
use PrestaSafe\EnvBridge\Commands\StatusCommand;
use PrestaSafe\EnvBridge\Commands\SwitchCommand;
use PrestaSafe\EnvBridge\Services\EncryptionService;

class EnvBridgeServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->publishConfig();
        $this->registerCommands();
    }

    /**
     * Register services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__.'/../config/envbridge.php',
            'envbridge'
        );

        $this->app->singleton(EncryptionService::class, function () {
            return new EncryptionService;
        });
    }

    /**
     * Publish the configuration file.
     */
    protected function publishConfig(): void
    {
        $this->publishes([
            __DIR__.'/../config/envbridge.php' => config_path('envbridge.php'),
        ], ['envbridge', 'envbridge-config']);
    }

    /**
     * Register the package commands.
     */
    protected function registerCommands(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                CloneCommand::class,
                DeleteCommand::class,
                InfoCommand::class,
                InitCommand::class,
                ListCommand::class,
                LoginCommand::class,
                PullCommand::class,
                PushCommand::class,
                RenameCommand::class,
                StatusCommand::class,
                SwitchCommand::class,
            ]);
        }
    }
}
