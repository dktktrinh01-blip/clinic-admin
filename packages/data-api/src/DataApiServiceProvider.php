<?php

namespace Infra\DataApi;

use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;
use Infra\DataApi\Console\IssueToken;
use Infra\DataApi\Console\ListTokens;
use Infra\DataApi\Console\RevokeToken;
use Infra\DataApi\Http\Middleware\AuthenticateDataApi;
use Infra\DataApi\Http\Middleware\RequireScope;

class DataApiServiceProvider extends ServiceProvider
{
    public function boot(Router $router): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        $router->aliasMiddleware('data-api', AuthenticateDataApi::class);
        $router->aliasMiddleware('data-api.scope', RequireScope::class);

        if ($this->app->runningInConsole()) {
            $this->commands([IssueToken::class, RevokeToken::class, ListTokens::class]);
        }
    }
}
