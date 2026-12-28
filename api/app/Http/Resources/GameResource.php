<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\DTOs\Games\AnswerResult;
use App\DTOs\Games\GameRound;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The current round of a game. The years and the correct artifact appear only after the answer.
 *
 * @mixin GameRound
 */
final class GameResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $result = $this->state->lastResult;

        return [
            'session_token' => $this->state->token,
            'round' => $this->state->round,
            'total_rounds' => $this->state->totalRounds,
            'score' => $this->state->score,
            'correct' => $this->state->correct,
            'status' => $this->state->status->value,
            'answered' => $this->state->answered,
            'current_pair' => HiddenArtifactResource::collection($this->artifacts),
            ...($result === null ? [] : $this->reveal($result)),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function reveal(AnswerResult $result): array
    {
        return [
            'is_correct' => $result->isCorrect,
            'correct_artifact_id' => $result->correctArtifactId,
            'chosen_artifact_id' => $result->chosenArtifactId,
            'revealed_artifacts' => RevealedArtifactResource::collection($this->artifacts),
            'next_image_urls' => $this->nextImageUrls,
        ];
    }
}
