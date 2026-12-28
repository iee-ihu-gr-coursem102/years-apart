<?php

namespace App\Providers;

use ApiPlatform\OpenApi\Factory\OpenApiFactoryInterface;
use App\Contracts\EuropeanaClientInterface;
use App\OpenApi\Endpoints\AuthEndpoints;
use App\OpenApi\Endpoints\CategoryEndpoints;
use App\OpenApi\Endpoints\DashboardEndpoints;
use App\OpenApi\Endpoints\GameEndpoints;
use App\OpenApi\Endpoints\GithubAuthEndpoints;
use App\OpenApi\Endpoints\ProfileEndpoints;
use App\OpenApi\Endpoints\SystemEndpoints;
use App\OpenApi\YearsApartOpenApiFactory;
use App\Services\Europeana\EuropeanaClient;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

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
        AuthEndpoints::class,
        GithubAuthEndpoints::class,
        ProfileEndpoints::class,
        CategoryEndpoints::class,
        GameEndpoints::class,
        DashboardEndpoints::class,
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
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(5)->by($this->loginKey($request)));
        RateLimiter::for('register', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));
        RateLimiter::for('current-password', fn (Request $request) => Limit::perMinute(5)->by($request->user()->id));
        RateLimiter::for('start-game', fn (Request $request) => Limit::perMinute(20)->by($this->playerKey($request)));
    }

    /**
     * Members are counted per account, guests per IP address.
     */
    private function playerKey(Request $request): string
    {
        $user = $request->user('sanctum');

        return $user === null ? "ip:{$request->ip()}" : "user:{$user->id}";
    }

    /**
     * MySQL compares emails ignoring case and accents, so the key does too: "Ánna@…" and "anna@…" share one limit.
     */
    private function loginKey(Request $request): string
    {
        $email = $request->input('email');

        return Str::lower(Str::transliterate(is_string($email) ? trim($email) : '')).'|'.$request->ip();
    }
}
