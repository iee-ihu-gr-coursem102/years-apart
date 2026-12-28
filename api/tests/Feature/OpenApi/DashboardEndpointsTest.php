<?php

declare(strict_types=1);

use ApiPlatform\OpenApi\Factory\OpenApiFactoryInterface;
use App\Models\Game;
use App\Models\User;

it('documents the status codes and exactly the fields of the dashboard', function () {
    $user = User::factory()->create();
    Game::factory()->for($user)->create();
    $data = $this->actingAs($user)->getJson('/api/dashboard')->json('data');

    $openApi = app(OpenApiFactoryInterface::class)();
    $fields = fn (string $schema): array => array_keys($openApi->getComponents()->getSchemas()[$schema]['properties']);

    expect(array_keys($openApi->getPaths()->getPath('/api/dashboard')->getGet()->getResponses()))->toEqualCanonicalizing([200, 401])
        ->and($fields('Dashboard'))->toEqualCanonicalizing(array_keys($data))
        ->and($fields('PlayerStats'))->toEqualCanonicalizing(array_keys($data['stats']))
        ->and($fields('RecentGame'))->toEqualCanonicalizing(array_keys($data['recent_games'][0]))
        ->and($fields('GameCategory'))->toEqualCanonicalizing(array_keys($data['recent_games'][0]['category']))
        ->and($fields('LeaderboardEntry'))->toEqualCanonicalizing(array_keys($data['leaderboard'][0]));
});
