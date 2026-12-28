<?php

declare(strict_types=1);

namespace App\Services\Games\Exceptions;

use DomainException;

/**
 * The token is unknown, or the game has expired.
 */
final class GameSessionNotFoundException extends DomainException
{
    public function __construct()
    {
        parent::__construct('This game does not exist or has expired.');
    }
}
