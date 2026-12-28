<?php

declare(strict_types=1);

namespace App\Services\Auth\Exceptions;

use App\Enums\GithubLoginError;
use RuntimeException;

/**
 * The GitHub account is genuine, but it may not be used to log in.
 */
final class GithubLoginException extends RuntimeException
{
    public function __construct(public readonly GithubLoginError $error)
    {
        parent::__construct($error->value);
    }
}
