<?php

declare(strict_types=1);

use ApiPlatform\OpenApi\Factory\OpenApiFactoryInterface;

it('documents every status code of the profile endpoints', function (string $path, string $method, array $statuses) {
    $operation = app(OpenApiFactoryInterface::class)()->getPaths()->getPath($path)?->{'get'.$method}();

    expect(array_keys($operation?->getResponses() ?? []))->toEqualCanonicalizing($statuses);
})->with([
    ['/api/me', 'Get', [200, 401]],
    ['/api/profile/nickname', 'Patch', [200, 400, 401, 419, 422]],
    ['/api/profile/password', 'Patch', [204, 400, 401, 403, 419, 422, 429]],
    ['/api/profile', 'Delete', [204, 400, 401, 419, 422, 429]],
]);
