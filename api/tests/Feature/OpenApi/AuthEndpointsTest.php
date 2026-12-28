<?php

declare(strict_types=1);

use ApiPlatform\OpenApi\Factory\OpenApiFactoryInterface;

it('documents every status code of the auth endpoints', function (string $path, array $statuses) {
    $operation = app(OpenApiFactoryInterface::class)()->getPaths()->getPath($path)?->getPost();

    expect(array_keys($operation?->getResponses() ?? []))->toEqualCanonicalizing($statuses);
})->with([
    ['/api/register', [201, 400, 409, 419, 422, 429]],
    ['/api/login', [200, 400, 401, 409, 419, 422, 429]],
    ['/api/logout', [204, 401, 419]],
]);

it('documents the GitHub login routes', function (string $path) {
    $operation = app(OpenApiFactoryInterface::class)()->getPaths()->getPath($path)?->getGet();

    expect(array_keys($operation?->getResponses() ?? []))->toBe([302]);
})->with(['/auth/github/redirect', '/auth/github/callback']);
