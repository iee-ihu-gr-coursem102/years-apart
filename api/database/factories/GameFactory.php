<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Category;
use App\Models\Game;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Game>
 */
class GameFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $correctAnswers = fake()->numberBetween(0, 10);

        return [
            'session_uuid' => (string) Str::uuid(),
            'user_id' => User::factory(),
            'category_id' => Category::factory(),
            'score' => $correctAnswers * 100,
            'correct_answers' => $correctAnswers,
            'total_rounds' => 10,
            'completed_at' => now(),
        ];
    }
}
