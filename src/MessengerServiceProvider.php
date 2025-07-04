<?php

namespace Dcs\Messenger;

use Dcs\Messenger\Console\MessengerCommand;
use Illuminate\Support\ServiceProvider;

class MessengerServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap the application services.
     */
    public function boot()
    {
        // dd('CmsServiceProvider booted!');
        // Load views, migrations, translations, and routes
        $this->loadViewsFrom(__DIR__ . '/resources/views', 'messenger');
        $this->loadMigrationsFrom(__DIR__ . '/database/migrations');
        $this->loadTranslationsFrom(__DIR__ . '/resources/lang', 'messenger');
        $this->loadRoutesFrom(__DIR__ . '/routes/web.php');




        // ... existing code ...

        // Publish assets
        // $this->publishes([
        //     __DIR__ . '/public' => public_path('messenger'),
        // ], 'messenger-assets');

        // Publish configuration files
        $this->publishes([
            __DIR__ . '/config/messenger.php' => config_path('messenger.php'),
        ], 'messenger-config');


        $this->publishes([
            __DIR__ . '/public' => public_path('vendor/dcs/messenger'),
        ], 'public');

        // Register console commands
        if ($this->app->runningInConsole()) {
            $this->commands([
                MessengerCommand::class,
            ]);
        }
        //copy config to the project
        $this->publishes([
            __DIR__ . '/config/messenger.php' => config_path('dcs/messenger.php'),
        ], 'config');
    }

    /**
     * Register the application services.
     */
    public function register()
    {
        // Merge configuration files
        // $this->mergeConfigFrom(
        //     __DIR__ . '/config/messenger.php',
        //     'dcs/messenger'
        // );
    }
}
