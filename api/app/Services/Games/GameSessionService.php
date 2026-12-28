<?php

declare(strict_types=1);

namespace App\Services\Games;

use App\DTOs\Games\AnswerResult;
use App\DTOs\Games\GameSession;
use App\DTOs\Games\GameSessionState;
use App\DTOs\Games\NewGameSession;
use App\Enums\GameMode;
use App\Repositories\ArtifactRepository;
use App\Repositories\GameSessionRepository;
use App\Services\Games\Exceptions\ArtifactNotInRoundException;
use App\Services\Games\Exceptions\GameAlreadyCompletedException;
use App\Services\Games\Exceptions\GameSessionForbiddenException;
use App\Services\Games\Exceptions\GameSessionNotFoundException;
use App\Services\Games\Exceptions\GuestCategoryNotAllowedException;
use App\Services\Games\Exceptions\MemberCategoryRequiredException;
use App\Services\Games\Exceptions\RoundNotAnsweredException;
use Closure;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Runs a game from the first round to the last. `$userId` is always the player who makes the request, null for a guest.
 */
final class GameSessionService
{
    private const int LOCK_SECONDS = 5;

    private const int LOCK_WAIT_SECONDS = 3;

    public function __construct(
        private readonly GameSessionRepository $sessions,
        private readonly ArtifactRepository $artifacts,
        private readonly GameCompletionService $completions,
    ) {}

    /**
     * @throws GuestCategoryNotAllowedException
     * @throws MemberCategoryRequiredException
     * @throws InvalidArgumentException when the mode does not match the player
     */
    public function start(NewGameSession $new): GameSessionState
    {
        $this->ensureCanStart($new);
        $session = new GameSession(Str::uuid()->toString(), $new->mode, $new->userId, $new->categoryId, $new->deck);
        $this->sessions->save($session);

        return $session->state();
    }

    /**
     * @throws GameSessionNotFoundException
     * @throws GameSessionForbiddenException
     */
    public function snapshot(string $token, ?int $userId): GameSessionState
    {
        $session = $this->sessionOf($token, $userId);
        $this->sessions->keepAlive($session);

        return $session->state();
    }

    /**
     * Returns the state with the result. A second answer in the same round returns the first result again and changes nothing. The answer of the final round
     * also saves a member game in MySQL. If that fails, repeating the answer tries it again.
     *
     * @throws GameSessionNotFoundException
     * @throws GameSessionForbiddenException
     * @throws ArtifactNotInRoundException
     * @throws LockTimeoutException
     */
    public function answer(string $token, int $chosenArtifactId, ?int $userId): GameSessionState
    {
        return $this->withLock($token, function () use ($token, $chosenArtifactId, $userId): GameSessionState {
            $session = $this->answerOnce($this->sessionOf($token, $userId), $chosenArtifactId);

            if ($session->isCompleted()) {
                $this->completions->complete($session);
            }

            return $session->state();
        });
    }

    /**
     * @throws GameSessionNotFoundException
     * @throws GameSessionForbiddenException
     * @throws GameAlreadyCompletedException
     * @throws RoundNotAnsweredException
     * @throws LockTimeoutException
     */
    public function next(string $token, ?int $userId): GameSessionState
    {
        return $this->withLock($token, function () use ($token, $userId): GameSessionState {
            $session = $this->sessionOf($token, $userId);
            $this->ensureCanAdvance($session);
            $session = $session->withNextRound();
            $this->sessions->save($session);

            return $session->state();
        });
    }

    /**
     * Requests for the same game run one after the other.
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    private function withLock(string $token, Closure $callback): mixed
    {
        return Cache::store('redis')->lock("game:lock:{$token}", self::LOCK_SECONDS)->block(self::LOCK_WAIT_SECONDS, $callback);
    }

    /**
     * A guest game has no owner: whoever has the token may play it.
     */
    private function sessionOf(string $token, ?int $userId): GameSession
    {
        $session = $this->sessions->find($token) ?? throw new GameSessionNotFoundException;

        if ($session->userId !== null && $session->userId !== $userId) {
            throw new GameSessionForbiddenException;
        }

        return $session;
    }

    private function ensureCanStart(NewGameSession $new): void
    {
        if (($new->mode === GameMode::Member) !== ($new->userId !== null)) {
            throw new InvalidArgumentException('A member game needs a user, and a quick game must not have one.');
        }

        if ($new->mode === GameMode::Quick && $new->categoryId !== null) {
            throw new GuestCategoryNotAllowedException;
        }

        if ($new->mode === GameMode::Member && $new->categoryId === null) {
            throw new MemberCategoryRequiredException;
        }
    }

    private function answerOnce(GameSession $session, int $chosenArtifactId): GameSession
    {
        if ($session->isAnswered()) {
            $this->sessions->keepAlive($session);

            return $session;
        }

        $session = $session->withAnswer($this->evaluate($session, $chosenArtifactId));
        $this->sessions->save($session);

        return $session;
    }

    private function evaluate(GameSession $session, int $chosenArtifactId): AnswerResult
    {
        if (! in_array($chosenArtifactId, $session->currentPair(), true)) {
            throw new ArtifactNotInRoundException;
        }

        $olderId = $this->olderArtifactId($session->currentPair());
        $isCorrect = $chosenArtifactId === $olderId;

        return new AnswerResult(
            isCorrect: $isCorrect,
            correctArtifactId: $olderId,
            chosenArtifactId: $chosenArtifactId,
            score: $session->score + ($isCorrect ? config('game.points_per_correct_answer') : 0),
            correct: $session->correct + (int) $isCorrect,
            gameCompleted: $session->isFinalRound(),
        );
    }

    /**
     * @param  array{int, int}  $pair
     */
    private function olderArtifactId(array $pair): int
    {
        [$a, $b] = $pair;
        $years = $this->artifacts->yearsById($pair);

        return $years[$a] < $years[$b] ? $a : $b;
    }

    private function ensureCanAdvance(GameSession $session): void
    {
        if ($session->isCompleted()) {
            throw new GameAlreadyCompletedException;
        }

        if (! $session->isAnswered()) {
            throw new RoundNotAnsweredException;
        }
    }
}
