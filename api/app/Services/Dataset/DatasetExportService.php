<?php

declare(strict_types=1);

namespace App\Services\Dataset;

use App\DTOs\Dataset\DatasetArtifact;
use App\DTOs\Dataset\DatasetCategory;
use App\Models\Artifact;
use App\Models\Category;
use App\Repositories\ArtifactRepository;
use App\Repositories\CategoryRepository;
use App\Services\Dataset\Exceptions\InvalidDatasetException;

/**
 * Copies the categories and approved artifacts of the local database to the dataset file. Never writes to the database.
 */
final class DatasetExportService
{
    public function __construct(
        private readonly CategoryRepository $categories,
        private readonly ArtifactRepository $artifacts,
        private readonly SampleDatasetFile $file,
    ) {}

    /**
     * @return list<DatasetCategory>
     *
     * @throws InvalidDatasetException
     */
    public function export(): array
    {
        $dataset = $this->categories->allBySlug()->map($this->toDataset(...))->values()->all();

        if (array_all($dataset, fn (DatasetCategory $category): bool => $category->artifacts === [])) {
            throw InvalidDatasetException::becauseNothingIsApproved();
        }

        $this->file->write($dataset);

        return $dataset;
    }

    private function toDataset(Category $category): DatasetCategory
    {
        $artifacts = $this->artifacts->approvedInCategory($category->id)
            ->map(fn (Artifact $artifact): DatasetArtifact => DatasetArtifact::fromArray($artifact->attributesToArray()));

        return new DatasetCategory($category->slug, $category->name, $category->description, $category->icon, $artifacts->values()->all());
    }
}
