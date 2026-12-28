<?php

declare(strict_types=1);

namespace App\Repositories;

use App\DTOs\Dashboard\PlayerStats;
use App\DTOs\Dataset\SampleGame;
use App\DTOs\Games\GameSession;
use App\Models\Game;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use stdClass;

final class GameRepository
{
    /**
     * The unique `session_uuid` makes this safe for two requests at the same moment: the second one gets the row of the first.
     */
    public function firstOrCreateFrom(GameSession $session): Game
    {
        return Game::query()->firstOrCreate(['session_uuid' => $session->token], [
            'user_id' => $session->userId,
            'category_id' => $session->categoryId,
            'score' => $session->score,
            'correct_answers' => $session->correct,
            'total_rounds' => count($session->deck),
            'completed_at' => now(),
        ]);
    }

    /**
     * The newest games of a member.
     *
     * @return Collection<int, Game>
     */
    public function latestOf(int $userId, int $limit): Collection
    {
        return Game::query()->where('user_id', $userId)->latest('completed_at')->latest('id')->limit($limit)->get();
    }

    /**
     * The best players in order, and also the given member if they are lower and have at least one game.
     *
     * @return list<PlayerStats>
     */
    public function ranking(int $limit, int $userId): array
    {
        return Game::query()
            ->fromSub($this->rankedPlayers(), 'ranked_players')
            ->where('position', '<=', $limit)
            ->orWhere('user_id', $userId)
            ->orderBy('position')
            ->toBase()
            ->get()
            ->map(fn (stdClass $row) => new PlayerStats(
                $row->user_id, $row->position, (int) $row->total_points, $row->total_games, (int) $row->correct_answers, (int) $row->total_rounds,
            ))
            ->all();
    }

    /**
     * DOUBLE keeps the full accuracy. A normal MySQL division keeps 4 decimals, so different players could look equal.
     *
     * @return Builder<Game>
     */
    private function rankedPlayers(): Builder
    {
        $totals = Game::query()->groupBy('user_id')->selectRaw(
            'user_id, SUM(score) AS total_points, COUNT(*) AS total_games, SUM(correct_answers) AS correct_answers, SUM(total_rounds) AS total_rounds'
        );

        return Game::query()->fromSub($totals, 'totals')->selectRaw(
            '*, ROW_NUMBER() OVER (ORDER BY total_points DESC, CAST(correct_answers AS DOUBLE) / total_rounds DESC, total_games DESC, user_id) AS position'
        );
    }

    /**
     * Uses INSERT IGNORE, so a game whose `session_uuid` already exists is skipped.
     *
     * @param  list<SampleGame>  $games
     * @return int The number of games created.
     */
    public function insertMissing(array $games): int
    {
        $now = now();
        $rows = array_map(fn (SampleGame $game): array => [
            ...$game->toAttributes(),
            'created_at' => $now,
            'updated_at' => $now,
        ], $games);

        return $rows === [] ? 0 : Game::query()->insertOrIgnore($rows);
    }
}
