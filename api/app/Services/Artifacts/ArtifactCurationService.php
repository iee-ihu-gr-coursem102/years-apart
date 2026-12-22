<?php

declare(strict_types=1);

namespace App\Services\Artifacts;

use App\Enums\ArtifactStatus;
use App\Repositories\ArtifactRepository;

/**
 * Review decisions on imported artifacts.
 */
final class ArtifactCurationService
{
    public function __construct(private readonly ArtifactRepository $artifacts) {}

    /**
     * @param  list<int>  $artifactIds
     * @return int The number of artifacts updated.
     */
    public function setStatus(array $artifactIds, ArtifactStatus $status): int
    {
        return $this->artifacts->updateStatus($artifactIds, $status);
    }
}
