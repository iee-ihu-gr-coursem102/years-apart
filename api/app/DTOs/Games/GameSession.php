<?php

declare(strict_types=1);

namespace App\DTOs\Games;

use App\Enums\GameMode;
use App\Enums\GameStatus;

/**
 * The complete state of a game, as saved in Redis. It contains the whole deck, so it must never leave the server.
 */
final readonly class GameSession
{
    /**
     * @param  list<array{int, int}>  $deck
     */
    public function __construct(
        public string $token,
        public GameMode $mode,
        public ?int $userId,
        public ?int $categoryId,
        public array $deck,
        public int $round = 1,
        public int $score = 0,
        public int $correct = 0,
        public GameStatus $status = GameStatus::Active,
        public ?AnswerResult $lastResult = null,
    ) {}

    /**
     * @return array{int, int}
     */
    public function currentPair(): array
    {
        return $this->deck[$this->round - 1];
    }

    /**
     * @return array{int, int}|array{} empty until the round is answered, and in the final round
     */
    public function nextPair(): array
    {
        return $this->isAnswered() ? $this->deck[$this->round] ?? [] : [];
    }

    public function isAnswered(): bool
    {
        return $this->lastResult !== null;
    }

    public function isFinalRound(): bool
    {
        return $this->round === count($this->deck);
    }

    public function isCompleted(): bool
    {
        return $this->status === GameStatus::Completed;
    }

    public function withAnswer(AnswerResult $result): self
    {
        return clone($this, [
            'score' => $result->score,
            'correct' => $result->correct,
            'status' => $result->gameCompleted ? GameStatus::Completed : GameStatus::Active,
            'lastResult' => $result,
        ]);
    }

    public function withNextRound(): self
    {
        return clone($this, ['round' => $this->round + 1, 'lastResult' => null]);
    }

    public function state(): GameSessionState
    {
        return new GameSessionState(
            token: $this->token,
            mode: $this->mode,
            categoryId: $this->categoryId,
            round: $this->round,
            totalRounds: count($this->deck),
            score: $this->score,
            correct: $this->correct,
            status: $this->status,
            currentPair: $this->currentPair(),
            nextPair: $this->nextPair(),
            answered: $this->isAnswered(),
            lastResult: $this->lastResult,
        );
    }
}
