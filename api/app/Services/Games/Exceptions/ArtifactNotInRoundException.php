<?php

declare(strict_types=1);

namespace App\Services\Games\Exceptions;

use DomainException;

/**
 * The chosen artifact is not one of the two artifacts of the current round.
 */
final class ArtifactNotInRoundException extends DomainException
{
    public function __construct()
    {
        parent::__construct('This artifact is not part of the current round.');
    }
}
