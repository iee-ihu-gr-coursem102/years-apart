<?php

namespace App\OpenApi\Endpoints;

use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\PathItem;
use ApiPlatform\OpenApi\Model\Response;
use ApiPlatform\OpenApi\OpenApi;
use App\OpenApi\Contracts\DocumentsEndpoints;
use App\OpenApi\Support\Spec;

/**
 * Documents the signed-in player's own account. The ValidationError schema comes from AuthEndpoints.
 *
 * The User schema is an allow-list: password, remember_token, is_admin and
 * github_id must never be added to it.
 */
final class ProfileEndpoints implements DocumentsEndpoints
{
    private const TAG = 'Auth & Profile';

    private const CSRF_NOTE = 'Send the XSRF-TOKEN cookie value in the X-XSRF-TOKEN header.';

    private const LIMIT_NOTE = ' Limit: 5 requests per minute per user, shared by password change and account deletion.';

    public function addTo(OpenApi $openApi): OpenApi
    {
        $openApi = Spec::withTag($openApi, self::TAG, 'Authentication and the signed-in player.');
        $openApi = Spec::withSessionAuth($openApi);
        $openApi = Spec::withSchema($openApi, 'User', $this->userSchema());
        $openApi = Spec::withSchema($openApi, 'UserResponse', $this->userResponseSchema());
        $openApi = Spec::withSchema($openApi, 'Message', $this->messageSchema());
        $openApi = Spec::withSchema($openApi, 'NicknameRequest', $this->nicknameSchema());
        $openApi = Spec::withSchema($openApi, 'PasswordRequest', $this->passwordSchema());
        $openApi = Spec::withSchema($openApi, 'DeleteAccountRequest', $this->deleteSchema());

        $openApi->getPaths()->addPath('/api/me', new PathItem(get: $this->currentUser()));
        $openApi->getPaths()->addPath('/api/profile/nickname', new PathItem(patch: $this->updateNickname()));
        $openApi->getPaths()->addPath('/api/profile/password', new PathItem(patch: $this->updatePassword()));
        $openApi->getPaths()->addPath('/api/profile', new PathItem(delete: $this->deleteAccount()));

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

    private function updateNickname(): Operation
    {
        return new Operation(
            operationId: 'updateNickname',
            tags: [self::TAG],
            responses: ['200' => Spec::json('The updated user.', 'UserResponse')] + $this->writeErrors(),
            summary: 'Change the nickname',
            description: self::CSRF_NOTE.' Only the nickname changes; any other field is ignored.',
            requestBody: Spec::requestBody('NicknameRequest'),
            security: [[Spec::SESSION_AUTH => []]],
        );
    }

    private function updatePassword(): Operation
    {
        $responses = [
            '204' => Spec::noContent('Password changed. This session stays signed in; other browsers are signed out.'),
            '403' => Spec::json('The account signs in with GitHub only and has no password (has_password is false).', 'Message'),
            '429' => Spec::json('Too many attempts.', 'Message'),
        ];

        return new Operation(
            operationId: 'updatePassword',
            tags: [self::TAG],
            responses: $responses + $this->writeErrors(),
            summary: 'Change the password',
            description: self::CSRF_NOTE.self::LIMIT_NOTE,
            requestBody: Spec::requestBody('PasswordRequest'),
            security: [[Spec::SESSION_AUTH => []]],
        );
    }

    private function deleteAccount(): Operation
    {
        $responses = [
            '204' => Spec::noContent('Account, games and sessions deleted; signed out.'),
            '429' => Spec::json('Too many attempts.', 'Message'),
        ];

        return new Operation(
            operationId: 'deleteAccount',
            tags: [self::TAG],
            responses: $responses + $this->writeErrors(),
            summary: 'Delete the account for good',
            description: 'Cannot be undone. current_password is required if has_password is true; GitHub-only accounts send no body. '.self::CSRF_NOTE.self::LIMIT_NOTE,
            requestBody: Spec::requestBody('DeleteAccountRequest', required: false),
            security: [[Spec::SESSION_AUTH => []]],
        );
    }

    /**
     * @return array<int, Response>
     */
    private function writeErrors(): array
    {
        return [
            '400' => Spec::json('Invalid JSON.', 'Message'),
            '401' => Spec::json('No valid session cookie.', 'Message'),
            '419' => Spec::json('Missing or expired CSRF token.', 'Message'),
            '422' => Spec::json('Missing or invalid fields.', 'ValidationError'),
        ];
    }

    private function nicknameSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['nickname'],
            'properties' => ['nickname' => ['type' => 'string', 'minLength' => 2, 'maxLength' => 100, 'example' => 'Ada']],
        ];
    }

    private function passwordSchema(): array
    {
        $password = ['type' => 'string', 'format' => 'password', 'minLength' => 8, 'maxLength' => 255, 'example' => 'password456'];

        return [
            'type' => 'object',
            'required' => ['current_password', 'password', 'password_confirmation'],
            'properties' => [
                'current_password' => ['type' => 'string', 'format' => 'password', 'example' => 'password123'],
                'password' => $password,
                'password_confirmation' => $password,
            ],
        ];
    }

    private function deleteSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => ['current_password' => ['type' => 'string', 'format' => 'password', 'example' => 'password123']],
        ];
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
