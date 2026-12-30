<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Game;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Game
 */
final class RecentGameResource extends JsonResource
{
    /**
     * `category` is null for an All Categories game, or if the category was deleted after the game.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'score' => $this->score,
            'correct_answers' => $this->correct_answers,
            'total_rounds' => $this->total_rounds,
            'category' => $this->category?->only(['slug', 'name']),
            'completed_at' => $this->completed_at->toIso8601String(),
        ];
    }
}
