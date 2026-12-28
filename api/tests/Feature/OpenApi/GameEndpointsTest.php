<?php

declare(strict_types=1);

use ApiPlatform\OpenApi\Factory\OpenApiFactoryInterface;

it('documents every status code of the game endpoints', function (string $path, string $method, array $statuses) {
    $operation = app(OpenApiFactoryInterface::class)()->getPaths()->getPath($path)?->{'get'.$method}();

    expect(array_keys($operation?->getResponses() ?? []))->toEqualCanonicalizing($statuses);
})->with([
    ['/api/categories', 'Get', [200]],
    ['/api/games', 'Post', [201, 400, 409, 419, 422, 429]],
    ['/api/games/{token}', 'Get', [200, 403, 404]],
    ['/api/games/{token}/answer', 'Post', [200, 400, 403, 404, 409, 419, 422]],
    ['/api/games/{token}/next', 'Post', [200, 400, 403, 404, 409, 419]],
]);

it('documents exactly the fields that a game returns', function (string $schema, bool $answered) {
    categoryWithArtifacts();
    $game = $this->postJson('/api/games');
    $answer = $this->postJson("/api/games/{$game->json('data.session_token')}/answer", ['artifact_id' => artifactIn($game)]);
    $schemas = app(OpenApiFactoryInterface::class)()->getComponents()->getSchemas();

    expect(array_keys($schemas[$schema]['properties']))->toEqualCanonicalizing(array_keys(($answered ? $answer : $game)->json('data')))
        ->and(array_keys($schemas['HiddenArtifact']['properties']))->toEqualCanonicalizing(array_keys($game->json('data.current_pair.0')))
        ->and(array_keys($schemas['RevealedArtifact']['properties']))->toEqualCanonicalizing(array_keys($answer->json('data.revealed_artifacts.0')));
})->with(['before the answer' => ['UnansweredGame', false], 'after the answer' => ['AnsweredGame', true]]);
