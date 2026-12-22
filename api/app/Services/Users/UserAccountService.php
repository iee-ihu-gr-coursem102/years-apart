<?php

declare(strict_types=1);

namespace App\Services\Users;

use App\DTOs\Users\NewUserData;
use App\DTOs\Users\UserProfileData;
use App\Models\User;
use App\Repositories\UserRepository;

final class UserAccountService
{
    public function __construct(private readonly UserRepository $users) {}

    public function create(NewUserData $data): User
    {
        return $this->users->create($data);
    }

    public function isEmailTaken(string $email): bool
    {
        return $this->users->emailExists($email);
    }

    /**
     * Apply an administrator's edit. An administrator can never change their own admin flag.
     */
    public function updateByAdmin(User $user, UserProfileData $data, User $admin): User
    {
        $isAdmin = $user->is($admin) ? null : $data->isAdmin;

        return $this->users->updateProfile($user, new UserProfileData($data->nickname, $data->email, $isAdmin));
    }
}
