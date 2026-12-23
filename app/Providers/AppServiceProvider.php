<?php

namespace App\Providers;

use App\Hub\Claude\AnthropicGateway;
use App\Hub\Claude\ClaudeGateway;
use App\View\Composers\HubLayoutComposer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(ClaudeGateway::class, AnthropicGateway::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Model::preventLazyLoading(! app()->isProduction());

        View::composer(['layouts.hub', 'layouts.guest'], HubLayoutComposer::class);
    }
}
