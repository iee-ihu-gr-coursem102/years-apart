<?php

declare(strict_types=1);

namespace App\Services\Dashboard;

use App\DTOs\Dashboard\Dashboard;
use App\DTOs\Dashboard\LeaderboardEntry;
use App\DTOs\Dashboard\PlayerStats;
use App\Models\Game;
use App\Repositories\CategoryRepository;
use App\Repositories\GameRepository;
use App\Repositories\UserRepository;
use Illuminate\Support\Collection;

/**
 * The statistics of a member and the global leaderboard. Nothing is saved: MySQL calculates them from `games` every time.
 */
final class DashboardService
{
    public function __construct(
        private readonly GameRepository $games,
        private readonly UserRepository $users,
        private readonly CategoryRepository $categories,
    ) {}

    public function for(int $userId): Dashboard
    {
        $size = config('game.leaderboard_size');
        $ranking = $this->games->ranking($size, $userId);

        return new Dashboard(
            stats: array_find($ranking, fn (PlayerStats $stats): bool => $stats->userId === $userId) ?? new PlayerStats($userId),
            recentGames: $this->recentGames($userId),
            leaderboard: $this->leaderboard(array_slice($ranking, 0, $size), $userId),
        );
    }

    /**
     * @return Collection<int, Game>
     */
    private function recentGames(int $userId): Collection
    {
        $games = $this->games->latestOf($userId, config('game.recent_games'));
        $categories = $this->categories->byId($games->pluck('category_id')->filter()->unique()->values()->all());

        return $games->each(fn (Game $game) => $game->setRelation('category', $categories->find($game->category_id)));
    }

    /**
     * @param  list<PlayerStats>  $players
     * @return list<LeaderboardEntry>
     */
    private function leaderboard(array $players, int $userId): array
    {
        $nicknames = $this->users->nicknamesById(array_column($players, 'userId'));
        $players = array_filter($players, fn (PlayerStats $stats): bool => isset($nicknames[$stats->userId]));

        return array_values(array_map(
            fn (PlayerStats $stats) => new LeaderboardEntry($stats, $nicknames[$stats->userId], $stats->userId === $userId),
            $players,
        ));
    }
}
