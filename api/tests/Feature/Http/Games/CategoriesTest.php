<?php

declare(strict_types=1);

use App\Models\Artifact;

it('lists All Categories with the total, then every category with at least 20 approved artifacts', function () {
    $playable = collect([categoryWithArtifacts(20), categoryWithArtifacts(21)]);
    categoryWithArtifacts(19);
    Artifact::factory()->for($playable[0])->create();
    Artifact::factory()->rejected()->for($playable[0])->create();

    $this->getJson('/api/categories')->assertOk()->assertExactJson([
        'data' => [[
            'slug' => 'all',
            'name' => 'All Categories',
            'description' => 'A mix of all the categories.',
            'icon' => '🏛️',
            'approved_artifacts_count' => 41,
        ], ...$playable->map(fn ($category, int $index): array => [
            'slug' => $category->slug,
            'name' => $category->name,
            'description' => $category->description,
            'icon' => $category->icon,
            'approved_artifacts_count' => 20 + $index,
        ])->sortBy('slug')->values()->all()],
    ]);
});

it('returns an empty list, without All Categories, when no category is playable', function () {
    $category = categoryWithArtifacts(19);
    Artifact::factory()->for($category)->create();
    Artifact::factory()->rejected()->for($category)->create();

    $this->getJson('/api/categories')->assertOk()->assertExactJson(['data' => []]);
});
