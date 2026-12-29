<?php

namespace Core\Financials\Providers;

use Illuminate\Support\ServiceProvider;

class FinancialsServiceProvider extends ServiceProvider
{
    public function register()
    {
        //
    }

    public function boot()
    {
        if ($this->app->runningInConsole()) {
            $this->commands([\Core\Financials\Commands\CheckAccountingSchema::class]);
        }
        $this->loadRoutesFrom(__DIR__ . '/../routes/accounting.php');
        $this->loadRoutesFrom(__DIR__ . '/../routes/dashboard.php');
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'financials');
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
    }
}
