<?php

declare(strict_types=1);

namespace App\Services\Games\Exceptions;

use DomainException;

/**
 * The category stopped being playable after the request was validated.
 */
final class CategoryNotPlayableException extends DomainException
{
    public function __construct()
    {
        parent::__construct('This category does not exist or cannot be played.');
    }
}
