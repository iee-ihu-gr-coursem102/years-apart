<?php

declare(strict_types=1);

namespace App\Services\Games\Exceptions;

use DomainException;

/**
 * The game belongs to a member, and somebody else tried to read or play it.
 */
final class GameSessionForbiddenException extends DomainException
{
    public function __construct()
    {
        parent::__construct('This game belongs to another player.');
    }
}
