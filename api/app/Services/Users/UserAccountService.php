<?php

declare(strict_types=1);

namespace App\Services\Users;

use App\DTOs\Users\NewUserData;
use App\DTOs\Users\UserProfileData;
use App\Models\User;
use App\Repositories\SessionRepository;
use App\Repositories\UserRepository;
use Illuminate\Support\Facades\DB;

final class UserAccountService
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly SessionRepository $sessions,
    ) {}

    public function create(NewUserData $data): User
    {
        return $this->users->create($data);
    }

    public function isEmailTaken(string $email): bool
    {
        return $this->users->emailExists($email);
    }

    public function changeNickname(User $user, string $nickname): User
    {
        return $this->users->updateNickname($user, $nickname);
    }

    /**
     * Sessions in other browsers end at their next request, because they no longer match the password.
     */
    public function changePassword(User $user, string $password): void
    {
        $this->users->updatePassword($user, $password);
    }

    /**
     * Deletes the account for good, with its login sessions. The database deletes its games (ON DELETE CASCADE).
     */
    public function delete(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $this->sessions->deleteForUser($user->id);
            $this->users->delete($user);
        });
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
