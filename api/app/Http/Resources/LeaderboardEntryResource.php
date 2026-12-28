<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\DTOs\Dashboard\LeaderboardEntry;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Every member sees these fields of the other members. Allow-list: never add email, github_id or is_admin.
 *
 * @mixin LeaderboardEntry
 */
final class LeaderboardEntryResource extends JsonResource
{
    /**
     * @return array<string, int|float|string|bool>
     */
    public function toArray(Request $request): array
    {
        return [
            'rank' => $this->stats->rank,
            'user_id' => $this->stats->userId,
            'nickname' => $this->nickname,
            'total_points' => $this->stats->totalPoints,
            'total_games' => $this->stats->totalGames,
            'accuracy' => $this->stats->accuracy(),
            'is_current_user' => $this->isCurrentUser,
        ];
    }
}
