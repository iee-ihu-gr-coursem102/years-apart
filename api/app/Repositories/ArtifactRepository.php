<?php

declare(strict_types=1);

namespace App\Repositories;

use App\DTOs\Europeana\ArtifactCandidate;
use App\Enums\ArtifactStatus;
use App\Models\Artifact;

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
     * @return list<array{id: int, category_id: int, year: int}>
     */
    public function approvedCandidates(?int $categoryId = null): array
    {
        $query = Artifact::query()->approved()->whereNotNull('year');

        if ($categoryId !== null) {
            $query->where('category_id', $categoryId);
        }

        return $query->get(['id', 'category_id', 'year'])
            ->map(fn (Artifact $artifact): array => [
                'id' => (int) $artifact->id,
                'category_id' => (int) $artifact->category_id,
                'year' => (int) $artifact->year,
            ])->all();
    }
}
