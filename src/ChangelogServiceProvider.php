<?php

namespace SpbeBali\Changelog;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\ServiceProvider;
use SpbeBali\Changelog\Console\InstallHookCommand;
use SpbeBali\Changelog\Console\RecordCommand;
use SpbeBali\Changelog\Console\SyncCommand;

class ChangelogServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/changelog.php', 'changelog');
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'changelog');

        if (config('changelog.route.enabled', true)) {
            $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
        }

        if ($this->app->runningInConsole()) {
            $this->commands([
                RecordCommand::class,
                InstallHookCommand::class,
                SyncCommand::class,
            ]);

            $this->callAfterResolving(Schedule::class, function (Schedule $schedule) {
                if (config('changelog.enabled') && config('changelog.git.url')) {
                    $schedule->command('changelog:sync')
                        ->everyMinute()
                        ->withoutOverlapping()
                        ->appendOutputTo(storage_path('logs/changelog-sync.log'));
                }
            });

            $this->publishes([
                __DIR__.'/../config/changelog.php' => config_path('changelog.php'),
            ], 'changelog-config');

            $this->publishes([
                __DIR__.'/../resources/views' => resource_path('views/vendor/changelog'),
            ], 'changelog-views');

            $this->publishes([
                __DIR__.'/../database/migrations' => database_path('migrations'),
            ], 'changelog-migrations');
        }
    }
}
