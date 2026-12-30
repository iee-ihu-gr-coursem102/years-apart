<?php

declare(strict_types=1);

namespace App\Services\Games;

use App\DTOs\Games\GameRound;
use App\DTOs\Games\GameSessionState;
use App\DTOs\Games\NewGameSession;
use App\Enums\GameMode;
use App\Repositories\ArtifactRepository;
use App\Services\Categories\CategoryService;
use App\Services\Games\Exceptions\ArtifactNotInRoundException;
use App\Services\Games\Exceptions\CategoryNotPlayableException;
use App\Services\Games\Exceptions\GameAlreadyCompletedException;
use App\Services\Games\Exceptions\GameSessionForbiddenException;
use App\Services\Games\Exceptions\GameSessionNotFoundException;
use App\Services\Games\Exceptions\GuestCategoryNotAllowedException;
use App\Services\Games\Exceptions\InsufficientArtifactsException;
use App\Services\Games\Exceptions\RoundNotAnsweredException;
use Illuminate\Contracts\Cache\LockTimeoutException;

/**
 * Everything the game endpoints need. `$userId` is always the player who makes the request, null for a guest.
 */
final class GameService
{
    public function __construct(
        private readonly CategoryService $categories,
        private readonly ArtifactRepository $artifacts,
        private readonly DeckGenerator $decks,
        private readonly GameSessionService $sessions,
    ) {}

    /**
     * A member plays the category with this slug. With `all` or no slug, the game has all the playable categories.
     * A guest never sends a slug.
     *
     * @throws GuestCategoryNotAllowedException
     * @throws CategoryNotPlayableException
     * @throws InsufficientArtifactsException
     */
    public function start(?int $userId, ?string $categorySlug): GameRound
    {
        $playable = array_column($this->categories->playable(), 'id', 'slug');
        $isMixed = $categorySlug === null || $categorySlug === CategoryService::ALL;
        $categoryId = $isMixed ? null : ($playable[$categorySlug] ?? throw new CategoryNotPlayableException);
        $candidates = $this->artifacts->approvedCandidates($categoryId === null ? array_values($playable) : [$categoryId]);

        return $this->round($this->sessions->start(new NewGameSession(
            deck: $this->decks->generate($candidates, config('game.rounds'), config('game.min_year_gap')),
            mode: $userId === null ? GameMode::Quick : GameMode::Member,
            userId: $userId,
            categoryId: $categoryId,
        )));
    }

    /**
     * @throws GameSessionNotFoundException
     * @throws GameSessionForbiddenException
     */
    public function current(string $token, ?int $userId): GameRound
    {
        return $this->round($this->sessions->snapshot($token, $userId));
    }

    /**
     * @throws GameSessionNotFoundException
     * @throws GameSessionForbiddenException
     * @throws ArtifactNotInRoundException
     * @throws LockTimeoutException
     */
    public function answer(string $token, int $chosenArtifactId, ?int $userId): GameRound
    {
        return $this->round($this->sessions->answer($token, $chosenArtifactId, $userId));
    }

    /**
     * @throws GameSessionNotFoundException
     * @throws GameSessionForbiddenException
     * @throws GameAlreadyCompletedException
     * @throws RoundNotAnsweredException
     * @throws LockTimeoutException
     */
    public function next(string $token, ?int $userId): GameRound
    {
        return $this->round($this->sessions->next($token, $userId));
    }

    private function round(GameSessionState $state): GameRound
    {
        $artifacts = $this->artifacts->byId([...$state->currentPair, ...$state->nextPair]);

        return new GameRound(
            state: $state,
            artifacts: array_map(fn (int $id) => $artifacts[$id], $state->currentPair),
            nextImageUrls: array_map(fn (int $id): string => $artifacts[$id]->image_url, $state->nextPair),
        );
    }
}
