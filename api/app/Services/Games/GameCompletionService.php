<?php

declare(strict_types=1);

namespace App\Services\Games;

use App\DTOs\Games\GameSession;
use App\Models\Game;
use App\Repositories\GameRepository;
use App\Repositories\UserRepository;
use App\Services\Games\Exceptions\GameNotCompletedException;
use Illuminate\Database\QueryException;

/**
 * Saves the final result of a member game in MySQL, at most once.
 */
final class GameCompletionService
{
    public function __construct(
        private readonly GameRepository $games,
        private readonly UserRepository $users,
    ) {}

    /**
     * Safe to repeat: the same game always returns the row that was saved first.
     *
     * @return Game|null null for a guest, or when the member deleted the account during the game
     *
     * @throws GameNotCompletedException
     */
    public function complete(GameSession $session): ?Game
    {
        if (! $session->isCompleted()) {
            throw new GameNotCompletedException;
        }

        return $session->userId === null ? null : $this->saveUnlessUserIsDeleted($session, $session->userId);
    }

    private function saveUnlessUserIsDeleted(GameSession $session, int $userId): ?Game
    {
        try {
            return $this->games->firstOrCreateFrom($session);
        } catch (QueryException $exception) {
            if ($this->users->exists($userId)) {
                throw $exception;
            }

            return null;
        }
    }
}
