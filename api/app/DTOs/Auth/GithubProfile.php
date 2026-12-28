<?php

declare(strict_types=1);

namespace App\DTOs\Auth;

/**
 * A GitHub account, as reported by GitHub. `email` is the verified primary email, or null if there is none.
 */
final readonly class GithubProfile
{
    public function __construct(
        public string $id,
        public ?string $name,
        public ?string $username,
        public ?string $email,
    ) {}
}
