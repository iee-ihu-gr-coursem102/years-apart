<?php

declare(strict_types=1);

namespace App\Services\Games\Exceptions;

use DomainException;

/**
 * The player tried to go to the next round without answering the current one.
 */
final class RoundNotAnsweredException extends DomainException
{
    public function __construct()
    {
        parent::__construct('Answer the current round first.');
    }
}
