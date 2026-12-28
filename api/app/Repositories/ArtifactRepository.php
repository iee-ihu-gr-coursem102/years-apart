<?php

declare(strict_types=1);

namespace App\Repositories;

use App\DTOs\Dataset\DatasetArtifact;
use App\DTOs\Europeana\ArtifactCandidate;
use App\Enums\ArtifactStatus;
use App\Models\Artifact;
use Illuminate\Database\Eloquent\Collection;

final class ArtifactRepository
{
    public function existingEuropeanaIds(array $europeanaIds): array
    {
        if ($europeanaIds === []) {
            return [];
        }

        return Artifact::query()
            ->whereIn('europeana_id', $europeanaIds)
            ->pluck('europeana_id')
            ->all();
    }

    /**
     * Uses INSERT IGNORE, so a row that already exists (even one inserted concurrently) is never updated.
     */
    public function insertPending(array $candidates, int $categoryId): int
    {
        $now = now();
        $rows = array_map(fn (ArtifactCandidate $candidate): array => [
            ...$candidate->toAttributes(),
            'category_id' => $categoryId,
            'status' => ArtifactStatus::Pending->value,
            'created_at' => $now,
            'updated_at' => $now,
        ], $candidates);

        return $rows === [] ? 0 : Artifact::query()->insertOrIgnore($rows);
    }

    public function updateStatus(array $artifactIds, ArtifactStatus $status): int
    {
        if ($artifactIds === []) {
            return 0;
        }

        return Artifact::query()->whereKey($artifactIds)->update(['status' => $status]);
    }

    public function existsInCategory(int $categoryId): bool
    {
        return Artifact::query()->where('category_id', $categoryId)->exists();
    }

    /**
     * Ordered by Europeana id, so repeated exports list artifacts in the same order.
     *
     * @return Collection<int, Artifact>
     */
    public function approvedInCategory(int $categoryId): Collection
    {
        return Artifact::query()->approved()->where('category_id', $categoryId)->orderBy('europeana_id')->get();
    }

    /**
     * Uses INSERT IGNORE, so an artifact that already exists keeps its status and curated fields.
     *
     * @param  list<DatasetArtifact>  $artifacts
     * @return int The number of artifacts created.
     */
    public function insertApproved(array $artifacts, int $categoryId): int
    {
        $now = now();
        $rows = array_map(fn (DatasetArtifact $artifact): array => [
            ...$artifact->toAttributes(),
            'category_id' => $categoryId,
            'status' => ArtifactStatus::Approved->value,
            'created_at' => $now,
            'updated_at' => $now,
        ], $artifacts);

        return $rows === [] ? 0 : Artifact::query()->insertOrIgnore($rows);
    }

    /**
     * @return array<int, int> category ID => number of approved artifacts
     */
    public function approvedCountsByCategory(): array
    {
        return Artifact::query()
            ->approved()
            ->groupBy('category_id')
            ->selectRaw('category_id, COUNT(*) AS approved_count')
            ->pluck('approved_count', 'category_id')
            ->all();
    }

    /**
     * @param  list<int>  $categoryIds
     * @return list<array{id: int, category_id: int, year: int}>
     */
    public function approvedCandidates(array $categoryIds): array
    {
        return Artifact::query()
            ->approved()
            ->whereNotNull('year')
            ->whereIn('category_id', $categoryIds)
            ->get(['id', 'category_id', 'year'])
            ->map(fn (Artifact $artifact): array => [
                'id' => (int) $artifact->id,
                'category_id' => (int) $artifact->category_id,
                'year' => (int) $artifact->year,
            ])->all();
    }

    /**
     * @param  list<int>  $artifactIds
     * @return Collection<int, Artifact> keyed by artifact ID
     */
    public function byId(array $artifactIds): Collection
    {
        return Artifact::query()->whereKey($artifactIds)->get()->keyBy('id');
    }

    /**
     * @param  list<int>  $artifactIds
     * @return array<int, int> artifact ID => signed year
     */
    public function yearsById(array $artifactIds): array
    {
        return Artifact::query()->whereKey($artifactIds)->pluck('year', 'id')->all();
    }
}
