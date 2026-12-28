<?php

declare(strict_types=1);

namespace App\DTOs\Games;

/**
 * The result of an answered round. `score` and `correct` are the totals of the game after this answer.
 */
final readonly class AnswerResult
{
    public function __construct(
        public bool $isCorrect,
        public int $correctArtifactId,
        public int $chosenArtifactId,
        public int $score,
        public int $correct,
        public bool $gameCompleted,
    ) {}

    public static function fromJson(string $json): self
    {
        $data = json_decode($json, true, flags: JSON_THROW_ON_ERROR);

        return new self(
            $data['is_correct'],
            $data['correct_artifact_id'],
            $data['chosen_artifact_id'],
            $data['score'],
            $data['correct'],
            $data['game_completed'],
        );
    }

    public function toJson(): string
    {
        return json_encode([
            'is_correct' => $this->isCorrect,
            'correct_artifact_id' => $this->correctArtifactId,
            'chosen_artifact_id' => $this->chosenArtifactId,
            'score' => $this->score,
            'correct' => $this->correct,
            'game_completed' => $this->gameCompleted,
        ], JSON_THROW_ON_ERROR);
    }
}
