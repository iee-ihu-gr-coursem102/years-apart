<?php

declare(strict_types=1);

namespace App\DTOs\Dataset;

use Carbon\CarbonInterface;

/**
 * A completed 10-round game of a sample member. A null `categoryId` means an "All Categories" game.
 */
final readonly class SampleGame
{
    private const int ROUNDS = 10;

    private const int POINTS_PER_CORRECT_ANSWER = 100;

    public function __construct(
        public string $sessionUuid,
        public int $userId,
        public ?int $categoryId,
        public int $correctAnswers,
        public CarbonInterface $completedAt,
    ) {}

    /**
     * Column values for the `games` table.
     *
     * @return array<string, mixed>
     */
    public function toAttributes(): array
    {
        return [
            'session_uuid' => $this->sessionUuid,
            'user_id' => $this->userId,
            'category_id' => $this->categoryId,
            'score' => $this->correctAnswers * self::POINTS_PER_CORRECT_ANSWER,
            'correct_answers' => $this->correctAnswers,
            'total_rounds' => self::ROUNDS,
            'completed_at' => $this->completedAt,
        ];
    }
}
