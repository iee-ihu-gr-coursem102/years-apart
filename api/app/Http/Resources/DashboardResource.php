<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\DTOs\Dashboard\Dashboard;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Dashboard
 */
final class DashboardResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'stats' => [
                'total_games' => $this->stats->totalGames,
                'total_points' => $this->stats->totalPoints,
                'accuracy' => $this->stats->accuracy(),
                'rank' => $this->stats->rank,
            ],
            'recent_games' => RecentGameResource::collection($this->recentGames),
            'leaderboard' => LeaderboardEntryResource::collection($this->leaderboard),
        ];
    }
}
