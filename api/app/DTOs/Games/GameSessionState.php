<?php

declare(strict_types=1);

namespace App\DTOs\Games;

use App\Enums\GameMode;
use App\Enums\GameStatus;

/**
 * What a player may know about their game. It has only the current pair, never the pairs of the next rounds.
 */
final readonly class GameSessionState
{
    /**
     * @param  array{int, int}  $currentPair  artifact IDs
     */
    public function __construct(
        public string $token,
        public GameMode $mode,
        public ?int $categoryId,
        public int $round,
        public int $totalRounds,
        public int $score,
        public int $correct,
        public GameStatus $status,
        public array $currentPair,
        public bool $answered,
        public ?AnswerResult $lastResult,
    ) {}
}
