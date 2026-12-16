<?php

namespace App\OpenApi\Contracts;

use ApiPlatform\OpenApi\OpenApi;

/**
 * Documents one group of Laravel API routes in the OpenAPI specification.
 *
 * API Platform only renders the docs (ADR-18): the routes themselves are served by
 * Laravel controllers. Every feature story adds one implementation for its routes
 * and registers it in AppServiceProvider.
 */
interface DocumentsEndpoints
{
    public function addTo(OpenApi $openApi): OpenApi;
}
