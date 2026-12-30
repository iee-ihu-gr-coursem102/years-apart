<?php

namespace App\OpenApi\Endpoints;

use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\PathItem;
use ApiPlatform\OpenApi\OpenApi;
use App\OpenApi\Contracts\DocumentsEndpoints;
use App\OpenApi\Support\Spec;

/**
 * Documents the list of playable categories.
 */
final class CategoryEndpoints implements DocumentsEndpoints
{
    private const TAG = 'Game';

    public function addTo(OpenApi $openApi): OpenApi
    {
        $openApi = Spec::withTag($openApi, self::TAG, 'The categories and the 10 rounds of a game.');
        $openApi = Spec::withSchema($openApi, 'Category', $this->categorySchema());
        $openApi = Spec::withSchema($openApi, 'CategoriesResponse', $this->categoriesResponseSchema());

        $openApi->getPaths()->addPath('/api/categories', new PathItem(get: $this->listCategories()));

        return $openApi;
    }

    private function listCategories(): Operation
    {
        return new Operation(
            operationId: 'listCategories',
            tags: [self::TAG],
            responses: ['200' => Spec::json('All Categories and the playable categories. The list is empty if no category is playable.', 'CategoriesResponse')],
            summary: 'List the categories',
            description: 'Returns every category that has at least 20 approved artifacts, and first the All Categories entry (slug all). Its count is the total of the others.',
        );
    }

    private function categorySchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['slug', 'name', 'description', 'icon', 'approved_artifacts_count'],
            'properties' => [
                'slug' => ['type' => 'string', 'description' => 'Send it as category_slug to start a game.', 'example' => 'paintings'],
                'name' => ['type' => 'string', 'example' => 'Paintings'],
                'description' => ['type' => ['string', 'null'], 'example' => 'Portraits, landscapes and scenes.'],
                'icon' => ['type' => ['string', 'null'], 'example' => '🖼️'],
                'approved_artifacts_count' => ['type' => 'integer', 'minimum' => 20, 'example' => 161],
            ],
        ];
    }

    private function categoriesResponseSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['data'],
            'properties' => ['data' => ['type' => 'array', 'items' => ['$ref' => '#/components/schemas/Category']]],
        ];
    }
}
