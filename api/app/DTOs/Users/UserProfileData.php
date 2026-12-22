<?php

declare(strict_types=1);

namespace App\DTOs\Users;

/**
 * Profile changes made by an administrator. A null `isAdmin` leaves the admin flag unchanged.
 */
final readonly class UserProfileData
{
    public function __construct(
        public string $nickname,
        public string $email,
        public ?bool $isAdmin,
    ) {}
}
