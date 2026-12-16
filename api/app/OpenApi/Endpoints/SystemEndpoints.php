<?php

namespace App\OpenApi\Endpoints;

use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\PathItem;
use ApiPlatform\OpenApi\OpenApi;
use App\OpenApi\Contracts\DocumentsEndpoints;
use App\OpenApi\Support\Spec;

/**
 * Documents infrastructure routes: GET /api/health and GET /sanctum/csrf-cookie.
 */
final class SystemEndpoints implements DocumentsEndpoints
{
    private const TAG = 'System';

    public function addTo(OpenApi $openApi): OpenApi
    {
        $openApi = Spec::withTag($openApi, self::TAG, 'Infrastructure and session bootstrap endpoints.');
        $openApi = Spec::withSchema($openApi, 'Health', $this->healthSchema());
        $openApi->getPaths()->addPath('/api/health', new PathItem(get: $this->health()));
        $openApi->getPaths()->addPath('/sanctum/csrf-cookie', new PathItem(get: $this->csrfCookie()));

        return $openApi;
    }

    private function health(): Operation
    {
        return new Operation(
            operationId: 'getHealth',
            tags: [self::TAG],
            responses: ['200' => Spec::json('Stack is up: the API reached MySQL and Redis.', 'Health')],
            summary: 'Check the API stack',
            description: 'Reports the PHP, Laravel, MySQL and Redis versions the API is running on.',
        );
    }

    private function csrfCookie(): Operation
    {
        return new Operation(
            operationId: 'getCsrfCookie',
            tags: [self::TAG],
            responses: ['204' => Spec::noContent('XSRF-TOKEN and session cookies were set.')],
            summary: 'Initialise CSRF protection',
            description: 'Call once before any login, register or other state-changing request. '
                .'Sets the XSRF-TOKEN cookie, whose value must be sent back in the X-XSRF-TOKEN header.',
        );
    }

    private function healthSchema(): array
    {
        $string = ['type' => 'string'];

        return [
            'type' => 'object',
            'required' => ['app', 'php', 'laravel', 'server', 'mysql', 'redis'],
            'properties' => [
                'app' => $string + ['example' => 'Years Apart'],
                'php' => $string + ['example' => '8.5.13'],
                'laravel' => $string + ['example' => '13.48.0'],
                'server' => $string + ['example' => 'FrankenPHP'],
                'mysql' => $string + ['example' => '9.7.4'],
                'redis' => ['type' => ['string', 'null'], 'example' => '8.12.2'],
            ],
        ];
    }
}
