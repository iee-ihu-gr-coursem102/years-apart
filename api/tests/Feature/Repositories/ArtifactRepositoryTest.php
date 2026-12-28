<?php

declare(strict_types=1);

use App\Models\Artifact;
use App\Models\Category;
use App\Repositories\ArtifactRepository;

it('returns only approved artifacts with lightweight candidate fields', function () {
    $approved = Artifact::factory()->approved()->create([
        'year' => -478,
    ]);

    Artifact::factory()->create([
        'category_id' => $approved->category_id,
    ]);

    Artifact::factory()->rejected()->create([
        'category_id' => $approved->category_id,
    ]);

    $candidates = (new ArtifactRepository)->approvedCandidates([$approved->category_id]);

    expect($candidates)->toBe([
        [
            'id' => (int) $approved->id,
            'category_id' => (int) $approved->category_id,
            'year' => -478,
        ],
    ]);
});

it('returns approved candidates only from the requested category', function () {
    $category = Category::factory()->create();
    $otherCategory = Category::factory()->create();

    $artifact = Artifact::factory()->approved()->create([
        'category_id' => $category->id,
        'year' => 1500,
    ]);

    Artifact::factory()->approved()->create([
        'category_id' => $otherCategory->id,
    ]);

    $candidates = (new ArtifactRepository)->approvedCandidates([$category->id]);

    expect($candidates)->toBe([
        [
            'id' => (int) $artifact->id,
            'category_id' => (int) $category->id,
            'year' => 1500,
        ],
    ]);
});
