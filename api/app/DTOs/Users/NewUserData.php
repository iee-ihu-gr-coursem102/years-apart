<?php

declare(strict_types=1);

namespace App\DTOs\Users;

/**
 * The details of a user account to create. `password` is plain text; the model hashes it.
 */
final readonly class NewUserData
{
    public function __construct(
        public string $nickname,
        public string $email,
        public string $password,
        public bool $isAdmin,
    ) {}
}
