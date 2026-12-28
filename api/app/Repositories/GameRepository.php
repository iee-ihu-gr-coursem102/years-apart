<?php

declare(strict_types=1);

namespace App\Repositories;

use App\DTOs\Dataset\SampleGame;
use App\Models\Game;

final class GameRepository
{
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
