<?php

declare(strict_types=1);

use App\DTOs\Dataset\DatasetArtifact;
use App\DTOs\Dataset\DatasetCategory;
use App\Services\Dataset\SampleDatasetFile;

/**
 * Checks the committed file itself (database/seeders/data/sample-dataset.json), so a bad export fails before
 * teammates seed it. Reading it also validates every field.
 */
function committedCategory(string $slug): DatasetCategory
{
    $category = array_find((new SampleDatasetFile)->read(), fn (DatasetCategory $category): bool => $category->slug === $slug);

    return $category ?? throw new RuntimeException("The committed dataset has no [{$slug}] category.");
}

/**
 * How many pairs can be made without using an artifact twice, pairing the older half with the newer half.
 *
 * @param  list<int>  $years  Oldest first.
 */
function countPairsWithYearGap(array $years, int $minimumGap): int
{
    $older = 0;
    $middle = intdiv(count($years), 2);

    foreach (array_slice($years, $middle) as $newerYear) {
        if ($older < $middle && $newerYear - $years[$older] >= $minimumGap) {
            $older++;
        }
    }

    return $older;
}

it('has enough artifacts in every category for a 10-round game', function (string $slug) {
    $category = committedCategory($slug);

    expect(count($category->artifacts))->toBeGreaterThanOrEqual(20)
        ->and(countPairsWithYearGap($category->years(), minimumGap: 20))->toBeGreaterThanOrEqual(10);
})->with(['sculptures', 'ceramics', 'paintings', 'costumes']);

it('contains every artifact only once', function () {
    $ids = array_merge(...array_map(
        fn (DatasetCategory $category): array => array_map(fn (DatasetArtifact $artifact): string => $artifact->europeanaId, $category->artifacts),
        (new SampleDatasetFile)->read(),
    ));

    expect($ids)->toHaveCount(count(array_unique($ids)));
});

it('credits the museum of every artifact', function () {
    $artifacts = array_merge(...array_map(fn (DatasetCategory $category): array => $category->artifacts, (new SampleDatasetFile)->read()));
    $uncredited = array_filter(
        $artifacts,
        fn (DatasetArtifact $artifact): bool => blank($artifact->dataProvider) || blank($artifact->rightsUrl) || blank($artifact->sourceUrl),
    );

    expect($uncredited)->toBeEmpty();
});
