<?php

declare(strict_types=1);

namespace App\Services\Games\Exceptions;

use DomainException;

/**
 * Guests always play with all categories.
 */
final class GuestCategoryNotAllowedException extends DomainException
{
    public function __construct()
    {
        parent::__construct('Guests cannot choose a category.');
    }
}
