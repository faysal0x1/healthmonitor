<?php

namespace faysal0x1\HealthMonitor\Providers;

use faysal0x1\HealthMonitor\Services\HealthCheckService;
use faysal0x1\HealthMonitor\Services\HealthMonitorService;
use faysal0x1\HealthMonitor\Services\TelegramNotificationService;
use faysal0x1\HealthMonitor\Services\DiscordNotificationService;
use faysal0x1\HealthMonitor\Http\Middleware\ErrorMonitoringMiddleware;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Contracts\Http\Kernel;

class HealthMonitorServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Merge module-local config
        $this->mergeConfigFrom(__DIR__.'/../config/healthmonitor.php', 'healthmonitor');

        // Register services
        $this->app->singleton(HealthCheckService::class);
        $this->app->singleton(TelegramNotificationService::class);
        $this->app->singleton(DiscordNotificationService::class);

        $this->app->singleton(HealthMonitorService::class, function ($app) {
            return new HealthMonitorService(
                $app->make(HealthCheckService::class),
                $app->make(TelegramNotificationService::class),
                $app->make(DiscordNotificationService::class)
            );
        });

        // Bind facade
        $this->app->alias(HealthMonitorService::class, 'healthmonitor');
    }

    public function boot(): void
    {
        // Register with Modulas
        $this->registerWithModulas();

        // Load routes
        $this->loadRoutes();

        // Load views
        $this->loadViews();

        // Load migrations
        $this->loadMigrations();

        // Register commands
        $this->registerCommands();

        // Schedule health checks
        $this->scheduleHealthChecks();

        // Register middleware
        $this->registerMiddleware();

        // Publish assets
        $this->publishAssets();
    }

    /**
     * Register this module with Modulas.
     */
    protected function registerWithModulas(): void
    {
        $package = 'faysal0x1/healthmonitor-module';
        $moduleKey = 'healthmonitor';
        $fullKey = $package . ':' . $moduleKey;

        // Register with Modulas
        config([
            "modules.modules.{$fullKey}" => [
                'package' => $package,
                'module_key' => $moduleKey,
                'enabled' => env('HEALTH_MONITOR_MODULE_ENABLED', true),
                'auto_register' => env('HEALTH_MONITOR_MODULE_AUTO_REGISTER', true),
                'provider' => self::class,
                'description' => 'A comprehensive health monitoring module for Laravel applications with Telegram and Discord notifications',
                'version' => '1.0.0',
                'author' => 'faysal0x1',
                'is_core' => false,
                'sort_order' => 0,
                'settings' => [
                    'enabled' => env('HEALTH_MONITOR_ENABLED', true),
                    'telegram_enabled' => env('HEALTH_MONITOR_TELEGRAM_ENABLED', false),
                    'discord_enabled' => env('HEALTH_MONITOR_DISCORD_ENABLED', false),
                ],
                'dependencies' => [],
            ],
        ]);
    }

    /**
     * Load module routes
     */
    private function loadRoutes(): void
    {
        $basePath = __DIR__.'/..';

        // Load web routes
        $webRoutes = $basePath.'/Routes/web.php';
        if (file_exists($webRoutes)) {
            Route::middleware('web')
                ->group($webRoutes);
        }

        // Load API routes
        $apiRoutes = $basePath.'/Routes/api.php';
        if (file_exists($apiRoutes)) {
            Route::middleware('api')
                ->prefix('api')
                ->group($apiRoutes);
        }

        // Load test routes (only in non-production)
        $testRoutes = $basePath.'/Routes/test.php';
        if (file_exists($testRoutes) && app()->environment('local', 'testing')) {
            Route::group([], $testRoutes);
        }
    }

    /**
     * Load module views
     */
    private function loadViews(): void
    {
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'healthmonitor');
    }

    /**
     * Load module migrations
     */
    private function loadMigrations(): void
    {
        // Try src/Database/Migrations first (package structure)
        if (is_dir(__DIR__.'/../../database/migrations')) {
            $this->loadMigrationsFrom(__DIR__.'/../../database/migrations');
        } elseif (is_dir(__DIR__.'/../Database/Migrations')) {
            // Fallback to old structure
            $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
        } elseif (is_dir(__DIR__.'/../database/migrations')) {
            // Alternative structure
            $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        }
    }

    /**
     * Register module commands
     */
    private function registerCommands(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                \faysal0x1\HealthMonitor\Console\Commands\HealthMonitorInstallCommand::class,
                \faysal0x1\HealthMonitor\Console\Commands\HealthMonitorStatusCommand::class,
                \faysal0x1\HealthMonitor\Console\Commands\HealthMonitorTestNotificationCommand::class,
                \faysal0x1\HealthMonitor\Console\Commands\HealthMonitorTestErrorCommand::class,
                \faysal0x1\HealthMonitor\Console\Commands\HealthMonitorCleanupCommand::class,
                \faysal0x1\HealthMonitor\Console\Commands\HealthMonitorConfigCommand::class,
                \faysal0x1\HealthMonitor\Console\Commands\HealthMonitorTelegramTestCommand::class,
            ]);
        }
    }

    /**
     * Schedule health checks
     */
    private function scheduleHealthChecks(): void
    {
        if (!config('healthmonitor.enabled', true)) {
            return;
        }

        // Basic health checks every minute
        Schedule::call(function () {
            app(HealthMonitorService::class)->performCheck('basic');
        })->everyMinute()->name('health-monitor-basic-checks');

        // Detailed health checks every 5 minutes
        Schedule::call(function () {
            app(HealthMonitorService::class)->performCheck('detailed');
        })->everyFiveMinutes()->name('health-monitor-detailed-checks');

        // Cleanup old data daily
        Schedule::call(function () {
            app(HealthMonitorService::class)->cleanup();
        })->daily()->name('health-monitor-cleanup');
    }

    /**
     * Register middleware
     */
    private function registerMiddleware(): void
    {
        if (!config('healthmonitor.enabled', true)) {
            return;
        }

        $kernel = $this->app->make(Kernel::class);
        $kernel->pushMiddleware(ErrorMonitoringMiddleware::class);
    }

    /**
     * Publish module assets
     */
    private function publishAssets(): void
    {
        // Publish migrations
        $this->publishes([
            __DIR__.'/../database/migrations' => database_path('migrations'),
        ], 'healthmonitor-migrations');

        // Publish config
        $this->publishes([
            __DIR__.'/../config/healthmonitor.php' => config_path('healthmonitor.php'),
        ], 'healthmonitor-config');

        // Publish to app/Modules (optional - for development)
        $this->publishes([
            __DIR__.'/..' => app_path('Modules/HealthMonitor'),
        ], 'healthmonitor-module');
    }
}