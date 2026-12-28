<?php

declare(strict_types=1);

namespace App\DTOs\Games;

use App\Enums\GameMode;
use App\Enums\GameStatus;

/**
 * What a player may know about their game. It has the current pair and, once the round is answered,
 * the next pair, so that its images can load early. It never has any other pair.
 */
final readonly class GameSessionState
{
    /**
     * @param  array{int, int}  $currentPair  artifact IDs
     * @param  array{int, int}|array{}  $nextPair  artifact IDs, for the image links only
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
        public array $nextPair,
        public bool $answered,
        public ?AnswerResult $lastResult,
    ) {}
}
