<?php

declare(strict_types=1);

namespace Dskripchenko\LaravelAdminJobs;

use Dskripchenko\LaravelAdmin\Plugin\Concerns\RegistersAdminPlugin;
use Dskripchenko\LaravelAdminJobs\Services\JobOperations;
use Dskripchenko\LaravelAdminJobs\Support\MascotShortcut;
use Illuminate\Support\ServiceProvider;

/**
 * The package's service provider. Auto-discovered through
 * `extra.laravel.providers`.
 */
final class AdminJobsServiceProvider extends ServiceProvider
{
    use RegistersAdminPlugin;

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/admin-jobs.php', 'admin-jobs');

        $this->app->singleton(JobOperations::class);

        $this->registerAdminPlugin(AdminJobsPlugin::class);

        // Registered here rather than in boot(): the translator caches a
        // locale's JSON lines on first use, and anything that translates
        // while the application boots would load them before this provider's
        // boot() could add the path, so it would never be read.
        $this->loadJsonTranslationsFrom(__DIR__.'/../resources/lang');
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/admin-jobs.php' => config_path('admin-jobs.php'),
        ], 'admin-jobs-config');

        $this->loadRoutesFrom(__DIR__.'/../routes/admin-jobs.php');

        MascotShortcut::register();
    }
}
