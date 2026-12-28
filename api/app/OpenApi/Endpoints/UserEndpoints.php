<?php

namespace App\OpenApi\Endpoints;

use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\PathItem;
use ApiPlatform\OpenApi\OpenApi;
use App\OpenApi\Contracts\DocumentsEndpoints;
use App\OpenApi\Support\Spec;

/**
 * Documents GET /api/user (Sanctum's authenticated-user route).
 *
 * The User schema is an allow-list: password, remember_token, is_admin and
 * github_id must never be added to it.
 */
final class UserEndpoints implements DocumentsEndpoints
{
    private const TAG = 'Auth & Profile';

    public function addTo(OpenApi $openApi): OpenApi
    {
        $openApi = Spec::withTag($openApi, self::TAG, 'Authentication and the signed-in player.');
        $openApi = Spec::withSessionAuth($openApi);
        $openApi = Spec::withSchema($openApi, 'User', $this->userSchema());
        $openApi = Spec::withSchema($openApi, 'UserResponse', $this->userResponseSchema());
        $openApi = Spec::withSchema($openApi, 'Message', $this->messageSchema());
        $openApi->getPaths()->addPath('/api/user', new PathItem(get: $this->currentUser()));

        return $openApi;
    }

    private function currentUser(): Operation
    {
        return new Operation(
            operationId: 'getCurrentUser',
            tags: [self::TAG],
            responses: [
                '200' => Spec::json('The signed-in user.', 'UserResponse'),
                '401' => Spec::json('No valid session cookie.', 'Message'),
            ],
            summary: 'Get the signed-in user',
            security: [[Spec::SESSION_AUTH => []]],
        );
    }

    private function userSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['id', 'nickname', 'email', 'has_password'],
            'properties' => [
                'id' => ['type' => 'integer', 'example' => 42],
                'nickname' => ['type' => 'string', 'example' => 'Ada'],
                'email' => ['type' => 'string', 'format' => 'email', 'example' => 'ada@example.com'],
                'has_password' => ['type' => 'boolean', 'description' => 'False for accounts that have no local password.', 'example' => true],
            ],
        ];
    }

    private function userResponseSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['data'],
            'properties' => ['data' => ['$ref' => '#/components/schemas/User']],
        ];
    }

    private function messageSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['message'],
            'properties' => ['message' => ['type' => 'string', 'example' => 'Unauthenticated.']],
        ];
    }
}
