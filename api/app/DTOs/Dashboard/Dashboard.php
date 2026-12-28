<?php

declare(strict_types=1);

namespace App\DTOs\Dashboard;

use App\Models\Game;
use Illuminate\Support\Collection;

final readonly class Dashboard
{
    /**
     * @param  Collection<int, Game>  $recentGames
     * @param  list<LeaderboardEntry>  $leaderboard
     */
    public function __construct(
        public PlayerStats $stats,
        public Collection $recentGames,
        public array $leaderboard,
    ) {}
}
