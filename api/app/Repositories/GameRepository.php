<?php

declare(strict_types=1);

namespace App\Repositories;

use App\DTOs\Dataset\SampleGame;
use App\DTOs\Games\GameSession;
use App\Models\Game;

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
