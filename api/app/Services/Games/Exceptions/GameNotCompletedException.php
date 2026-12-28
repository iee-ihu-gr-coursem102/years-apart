<?php

declare(strict_types=1);

namespace App\Services\Games\Exceptions;

use DomainException;

/**
 * Only a game whose final round is answered can be saved.
 */
final class GameNotCompletedException extends DomainException
{
    public function __construct()
    {
        parent::__construct('This game is not completed yet.');
    }
}
