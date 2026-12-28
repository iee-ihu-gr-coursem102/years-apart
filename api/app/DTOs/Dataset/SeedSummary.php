<?php

declare(strict_types=1);

namespace App\DTOs\Dataset;

/**
 * How many records `dev:seed` created. Records that already existed are not counted, except in `skippedArtifacts`.
 */
final readonly class SeedSummary
{
    public function __construct(
        public int $users,
        public int $categories,
        public int $artifacts,
        public int $skippedArtifacts,
        public int $games,
    ) {}
}
