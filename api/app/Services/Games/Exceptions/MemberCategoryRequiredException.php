<?php

declare(strict_types=1);

namespace App\Services\Games\Exceptions;

use DomainException;

/**
 * Members always play exactly one category. Only guests play with mixed categories.
 */
final class MemberCategoryRequiredException extends DomainException
{
    public function __construct()
    {
        parent::__construct('Choose one category to play.');
    }
}
