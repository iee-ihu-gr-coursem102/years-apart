<?php

declare(strict_types=1);

namespace App\DTOs\Categories;

/**
 * A category with enough approved artifacts for a game, or the All Categories entry, which has no id.
 */
final readonly class PlayableCategory
{
    public function __construct(
        public ?int $id,
        public string $slug,
        public string $name,
        public ?string $description,
        public ?string $icon,
        public int $approvedArtifactsCount,
    ) {}
}
