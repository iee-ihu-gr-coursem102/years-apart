<?php

namespace App\Providers;

use ApiPlatform\OpenApi\Factory\OpenApiFactoryInterface;
use App\Contracts\EuropeanaClientInterface;
use App\OpenApi\Endpoints\SystemEndpoints;
use App\OpenApi\Endpoints\UserEndpoints;
use App\OpenApi\YearsApartOpenApiFactory;
use App\Services\Europeana\EuropeanaClient;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * The Europeana client is resolved through its contract, so tests can swap in FakeEuropeanaClient.
     *
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        EuropeanaClientInterface::class => EuropeanaClient::class,
    ];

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
