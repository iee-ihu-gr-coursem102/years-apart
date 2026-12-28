<?php

declare(strict_types=1);

namespace App\Services\Games\Exceptions;

use DomainException;

/**
 * There is no next round, because the final one is already answered.
 */
final class GameAlreadyCompletedException extends DomainException
{
    public function __construct()
    {
        parent::__construct('This game is already completed.');
    }
}
