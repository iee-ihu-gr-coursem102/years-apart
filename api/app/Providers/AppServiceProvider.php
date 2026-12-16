<?php

namespace App\Providers;

use ApiPlatform\OpenApi\Factory\OpenApiFactoryInterface;
use App\OpenApi\Endpoints\SystemEndpoints;
use App\OpenApi\Endpoints\UserEndpoints;
use App\OpenApi\YearsApartOpenApiFactory;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * OpenAPI documentation classes rendered at /api/docs (ADR-18).
     * Every new /api route adds its DocumentsEndpoints class here, in the same PR.
     */
    private const OPENAPI_ENDPOINTS = [
        SystemEndpoints::class,
        UserEndpoints::class,
    ];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->tag(self::OPENAPI_ENDPOINTS, 'openapi.endpoints');

        $this->app->extend(OpenApiFactoryInterface::class, fn (OpenApiFactoryInterface $factory, Application $app) => new YearsApartOpenApiFactory($factory, $app->tagged('openapi.endpoints')));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
