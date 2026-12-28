<?php

declare(strict_types=1);

namespace App\OpenApi\Endpoints;

use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\PathItem;
use ApiPlatform\OpenApi\Model\Response;
use ApiPlatform\OpenApi\OpenApi;
use App\OpenApi\Contracts\DocumentsEndpoints;
use App\OpenApi\Support\Spec;

/**
 * Documents register, login and logout. The User and Message schemas come from ProfileEndpoints.
 */
final class AuthEndpoints implements DocumentsEndpoints
{
    private const TAG = 'Auth & Profile';

    private const CSRF_NOTE = 'Call GET /sanctum/csrf-cookie first and send the XSRF-TOKEN cookie value in the X-XSRF-TOKEN header.';

    public function addTo(OpenApi $openApi): OpenApi
    {
        $openApi = Spec::withTag($openApi, self::TAG, 'Authentication and the signed-in player.');
        $openApi = Spec::withSessionAuth($openApi);
        $openApi = Spec::withValidationErrorSchema($openApi);
        $openApi = Spec::withSchema($openApi, 'RegisterRequest', $this->registerSchema());
        $openApi = Spec::withSchema($openApi, 'LoginRequest', $this->loginSchema());

        $openApi->getPaths()->addPath('/api/register', new PathItem(post: $this->register()));
        $openApi->getPaths()->addPath('/api/login', new PathItem(post: $this->login()));
        $openApi->getPaths()->addPath('/api/logout', new PathItem(post: $this->logout()));

        return $openApi;
    }

    private function register(): Operation
    {
        return new Operation(
            operationId: 'register',
            tags: [self::TAG],
            responses: ['201' => Spec::json('Account created and signed in.', 'UserResponse')] + $this->guestErrors(),
            summary: 'Create an account and sign in',
            description: self::CSRF_NOTE.' Limit: 10 requests per minute per IP address.',
            requestBody: Spec::requestBody('RegisterRequest'),
        );
    }

    private function login(): Operation
    {
        $responses = [
            '200' => Spec::json('Signed in.', 'UserResponse'),
            '401' => Spec::json('Wrong email or password. The message never says which one.', 'Message'),
        ];

        return new Operation(
            operationId: 'login',
            tags: [self::TAG],
            responses: $responses + $this->guestErrors(),
            summary: 'Sign in with email and password',
            description: self::CSRF_NOTE.' Limit: 5 requests per minute per email and IP address.',
            requestBody: Spec::requestBody('LoginRequest'),
        );
    }

    private function logout(): Operation
    {
        return new Operation(
            operationId: 'logout',
            tags: [self::TAG],
            responses: [
                '204' => Spec::noContent('Signed out; the session no longer exists.'),
                '401' => Spec::json('No valid session cookie.', 'Message'),
                '419' => Spec::json('Missing or expired CSRF token.', 'Message'),
            ],
            summary: 'Sign out',
            description: self::CSRF_NOTE,
            security: [[Spec::SESSION_AUTH => []]],
        );
    }

    /**
     * @return array<int, Response>
     */
    private function guestErrors(): array
    {
        return [
            '400' => Spec::json('Invalid JSON, or the Origin header is missing or not allowed.', 'Message'),
            '409' => Spec::json('Already signed in.', 'Message'),
            '419' => Spec::json('Missing or expired CSRF token.', 'Message'),
            '422' => Spec::json('Missing or invalid fields.', 'ValidationError'),
            '429' => Spec::json('Too many attempts.', 'Message'),
        ];
    }

    private function registerSchema(): array
    {
        $password = ['type' => 'string', 'format' => 'password', 'minLength' => 8, 'maxLength' => 255, 'example' => 'password123'];

        return [
            'type' => 'object',
            'required' => ['nickname', 'email', 'password', 'password_confirmation'],
            'properties' => [
                'nickname' => ['type' => 'string', 'minLength' => 2, 'maxLength' => 100, 'example' => 'Ada'],
                'email' => ['type' => 'string', 'format' => 'email', 'maxLength' => 255, 'example' => 'ada@example.com'],
                'password' => $password,
                'password_confirmation' => $password,
            ],
        ];
    }

    private function loginSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['email', 'password'],
            'properties' => [
                'email' => ['type' => 'string', 'format' => 'email', 'example' => 'ada@example.com'],
                'password' => ['type' => 'string', 'format' => 'password', 'example' => 'password123'],
            ],
        ];
    }
}
