<?php

namespace ApprovalEngine;

use Illuminate\Support\ServiceProvider;

class ApprovalEngineServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../config/approval.php',
            'approval'
        );

        $this->app->bind(
            \ApprovalEngine\Contracts\HrmResolverInterface::class,
            config('approval.hrm_resolver', \ApprovalEngine\Services\StubHrmResolver::class)
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
        $this->loadRoutesFrom(__DIR__ . '/../routes/api.php');

        if ($this->app->runningInConsole()) {
            $this->commands([
                \ApprovalEngine\Console\ProcessSlaEscalationsCommand::class,
            ]);
            $this->publishes([
                __DIR__ . '/../config/approval.php' => config_path('approval.php'),
            ], 'approval-config');
        }
    }
}
