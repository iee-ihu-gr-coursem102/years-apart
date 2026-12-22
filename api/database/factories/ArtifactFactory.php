<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ArtifactStatus;
use App\Models\Artifact;
use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Artifact>
 */
class ArtifactFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $recordId = '/2048128/item_'.Str::uuid();

        return [
            'europeana_id' => $recordId,
            'category_id' => Category::factory(),
            'title' => Str::title(fake()->words(3, true)),
            'year' => fake()->boolean() ? fake()->numberBetween(-3000, -1) : fake()->numberBetween(1, 2000),
            'material' => fake()->randomElement(['Marble', 'Bronze', 'Oil on canvas', 'Terracotta', 'Parchment']),
            'description' => fake()->sentence(12),
            'image_url' => 'https://api.europeana.eu/thumbnail/v2/url.json?uri=https%3A%2F%2Fexample.org'.$recordId.'.jpg',
            'source_url' => 'https://www.europeana.eu/en/item'.$recordId,
            'rights_url' => 'http://creativecommons.org/publicdomain/mark/1.0/',
            'data_provider' => fake()->company().' Museum',
            'status' => ArtifactStatus::Pending,
        ];
    }

    /**
     * Approved for gameplay.
     */
    public function approved(): static
    {
        return $this->state(fn (array $attributes) => ['status' => ArtifactStatus::Approved]);
    }

    /**
     * Rejected during admin review.
     */
    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => ['status' => ArtifactStatus::Rejected]);
    }

    /**
     * Dated Before the Common Era (negative year).
     */
    public function bce(): static
    {
        return $this->state(fn (array $attributes) => ['year' => fake()->numberBetween(-3000, -1)]);
    }

    /**
     * Dated in the Common Era (positive year).
     */
    public function ce(): static
    {
        return $this->state(fn (array $attributes) => ['year' => fake()->numberBetween(1, 2000)]);
    }
}
