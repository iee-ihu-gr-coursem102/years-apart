<?php

namespace App\OpenApi\Endpoints;

use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\PathItem;
use ApiPlatform\OpenApi\OpenApi;
use App\OpenApi\Contracts\DocumentsEndpoints;
use App\OpenApi\Support\Spec;

/**
 * Documents the dashboard of the signed-in member. The Message schema comes from ProfileEndpoints.
 *
 * LeaderboardEntry is an allow-list: email, github_id and is_admin must never be added to it.
 */
final class DashboardEndpoints implements DocumentsEndpoints
{
    private const TAG = 'Dashboard';

    public function addTo(OpenApi $openApi): OpenApi
    {
        $openApi = Spec::withTag($openApi, self::TAG, 'The statistics of the signed-in member and the leaderboard.');
        $openApi = Spec::withSessionAuth($openApi);

        foreach ($this->schemas() as $name => $properties) {
            $openApi = Spec::withSchema($openApi, $name, ['type' => 'object', 'required' => array_keys($properties), 'properties' => $properties]);
        }

        $openApi->getPaths()->addPath('/api/dashboard', new PathItem(get: $this->getDashboard()));

        return $openApi;
    }

    private function getDashboard(): Operation
    {
        return new Operation(
            operationId: 'getDashboard',
            tags: [self::TAG],
            responses: [
                '200' => Spec::json('The dashboard of the signed-in member.', 'DashboardResponse'),
                '401' => Spec::json('No valid session cookie.', 'Message'),
            ],
            summary: 'Get the dashboard',
            description: 'The totals and the last 5 games of the member, and the top 10 players. Only completed member games count.',
            security: [[Spec::SESSION_AUTH => []]],
        );
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function schemas(): array
    {
        return [
            'PlayerStats' => $this->totals() + [
                'rank' => ['type' => ['integer', 'null'], 'minimum' => 1, 'description' => 'Position among all players. Null without games.', 'example' => 1],
            ],
            'GameCategory' => ['slug' => ['type' => 'string', 'example' => 'paintings'], 'name' => ['type' => 'string', 'example' => 'Paintings']],
            'RecentGame' => $this->recentGame(),
            'LeaderboardEntry' => $this->leaderboardEntry(),
            'Dashboard' => [
                'stats' => $this->ref('PlayerStats'),
                'recent_games' => ['type' => 'array', 'maxItems' => 5, 'items' => $this->ref('RecentGame'), 'description' => 'Newest first.'],
                'leaderboard' => ['type' => 'array', 'maxItems' => 10, 'items' => $this->ref('LeaderboardEntry'), 'description' => 'Best player first.'],
            ],
            'DashboardResponse' => ['data' => $this->ref('Dashboard')],
        ];
    }

    private function totals(): array
    {
        return [
            'total_games' => ['type' => 'integer', 'example' => 6],
            'total_points' => ['type' => 'integer', 'example' => 4900],
            'accuracy' => ['type' => 'number', 'minimum' => 0, 'maximum' => 100, 'description' => 'Correct answers in all rounds, in percent.', 'example' => 81.7],
        ];
    }

    private function recentGame(): array
    {
        return [
            'id' => ['type' => 'integer', 'example' => 12],
            'score' => ['type' => 'integer', 'example' => 800],
            'correct_answers' => ['type' => 'integer', 'example' => 8],
            'total_rounds' => ['type' => 'integer', 'example' => 10],
            'category' => ['anyOf' => [$this->ref('GameCategory'), ['type' => 'null']], 'description' => 'Null for an All Categories game, or if the category was deleted later.'],
            'completed_at' => ['type' => 'string', 'format' => 'date-time', 'example' => '2026-12-29T18:30:00+00:00'],
        ];
    }

    private function leaderboardEntry(): array
    {
        return [
            'rank' => ['type' => 'integer', 'minimum' => 1, 'example' => 1],
            'user_id' => ['type' => 'integer', 'example' => 42],
            'nickname' => ['type' => 'string', 'example' => 'Ada'],
            ...$this->totals(),
            'is_current_user' => ['type' => 'boolean', 'example' => true],
        ];
    }

    private function ref(string $schema): array
    {
        return ['$ref' => '#/components/schemas/'.$schema];
    }
}
