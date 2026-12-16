<?php

namespace App\OpenApi;

use ApiPlatform\OpenApi\Factory\OpenApiFactoryInterface;
use ApiPlatform\OpenApi\OpenApi;
use App\OpenApi\Contracts\DocumentsEndpoints;

/**
 * Decorates API Platform's OpenAPI factory and lets every registered
 * DocumentsEndpoints class add its paths, schemas and tags.
 */
final class YearsApartOpenApiFactory implements OpenApiFactoryInterface
{
    /**
     * @param  iterable<DocumentsEndpoints>  $endpoints
     */
    public function __construct(
        private readonly OpenApiFactoryInterface $decorated,
        private readonly iterable $endpoints,
    ) {}

    public function __invoke(array $context = []): OpenApi
    {
        $openApi = ($this->decorated)($context);

        foreach ($this->endpoints as $endpoints) {
            $openApi = $endpoints->addTo($openApi);
        }

        return $openApi;
    }
}
