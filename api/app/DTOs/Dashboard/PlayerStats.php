<?php

declare(strict_types=1);

namespace App\DTOs\Dashboard;

/**
 * The totals of all the completed games of one member. `rank` is null for a member without games.
 */
final readonly class PlayerStats
{
    public function __construct(
        public int $userId,
        public ?int $rank = null,
        public int $totalPoints = 0,
        public int $totalGames = 0,
        public int $correctAnswers = 0,
        public int $totalRounds = 0,
    ) {}

    /**
     * Percentage of correct answers in all the rounds together, not the average of the games.
     */
    public function accuracy(): float
    {
        return $this->totalRounds === 0 ? 0.0 : round($this->correctAnswers / $this->totalRounds * 100, 1);
    }
}
