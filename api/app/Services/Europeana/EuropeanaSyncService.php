<?php

declare(strict_types=1);

namespace App\Services\Europeana;

use App\Contracts\EuropeanaClientInterface;
use App\DTOs\Europeana\ArtifactCandidate;
use App\DTOs\Europeana\ImportSummary;
use App\DTOs\Europeana\SearchCriteria;
use App\Enums\DiscardReason;
use App\Repositories\ArtifactRepository;
use App\Services\Europeana\Exceptions\EuropeanaException;

/**
 * Imports one Europeana search page as pending artifacts: fetch → map (English, image URL, year)
 * → drop known ids → verify images → insert. Existing rows are never updated.
 */
final class EuropeanaSyncService
{
    public function __construct(
        private readonly EuropeanaClientInterface $client,
        private readonly EuropeanaRecordMapper $mapper,
        private readonly ImageAvailabilityChecker $imageChecker,
        private readonly ArtifactRepository $artifacts,
    ) {}

    /**
     * @throws EuropeanaException
     */
    public function import(SearchCriteria $criteria, int $categoryId): ImportSummary
    {
        $mapped = array_map($this->mapper->map(...), $this->client->search($criteria));
        $candidates = array_values(array_filter($mapped, fn ($result): bool => $result instanceof ArtifactCandidate));
        $discards = array_values(array_filter($mapped, fn ($result): bool => $result instanceof DiscardReason));

        $newCandidates = $this->withoutKnownIds($candidates);
        $verified = $this->withAvailableImages($newCandidates);
        $imported = $this->artifacts->insertPending($verified, $categoryId);

        $brokenImages = array_fill(0, count($newCandidates) - count($verified), DiscardReason::BrokenImage);
        $skippedDuplicates = count($candidates) - count($newCandidates) + count($verified) - $imported;

        return ImportSummary::fromOutcome($imported, $skippedDuplicates, [...$discards, ...$brokenImages]);
    }

    /**
     * Drop repeats inside the batch and ids already stored, before spending HTTP requests on their images.
     *
     * @param  list<ArtifactCandidate>  $candidates
     * @return list<ArtifactCandidate>
     */
    private function withoutKnownIds(array $candidates): array
    {
        $unique = [];

        foreach ($candidates as $candidate) {
            $unique[$candidate->europeanaId] ??= $candidate;
        }

        $known = array_flip($this->artifacts->existingEuropeanaIds(array_keys($unique)));

        return array_values(array_diff_key($unique, $known));
    }

    /**
     * @param  list<ArtifactCandidate>  $candidates
     * @return list<ArtifactCandidate>
     */
    private function withAvailableImages(array $candidates): array
    {
        $available = array_flip($this->imageChecker->availableUrls(
            array_map(fn (ArtifactCandidate $candidate): string => $candidate->imageUrl, $candidates),
        ));

        return array_values(array_filter(
            $candidates,
            fn (ArtifactCandidate $candidate): bool => isset($available[$candidate->imageUrl]),
        ));
    }
}
