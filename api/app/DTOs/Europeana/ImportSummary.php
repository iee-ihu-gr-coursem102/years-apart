<?php

declare(strict_types=1);

namespace App\DTOs\Europeana;

use App\Enums\DiscardReason;

/**
 * The outcome of one Europeana import batch.
 */
final readonly class ImportSummary
{
    public function __construct(
        public int $imported,
        public int $skippedDuplicates,
        public int $discardedInvalidDate,
        public int $discardedNonEnglish,
        public int $discardedImage,
    ) {}

    /**
     * Build a summary by counting the reasons records were discarded.
     *
     * @param  list<DiscardReason>  $discards
     */
    public static function fromOutcome(int $imported, int $skippedDuplicates, array $discards): self
    {
        $count = fn (DiscardReason ...$reasons): int => count(array_filter(
            $discards,
            fn (DiscardReason $discard): bool => in_array($discard, $reasons, true),
        ));

        return new self(
            imported: $imported,
            skippedDuplicates: $skippedDuplicates,
            discardedInvalidDate: $count(DiscardReason::InvalidDate),
            discardedNonEnglish: $count(DiscardReason::NonEnglish),
            discardedImage: $count(DiscardReason::MissingImage, DiscardReason::BrokenImage),
        );
    }
}
