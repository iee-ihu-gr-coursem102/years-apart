<?php

declare(strict_types=1);

namespace App\Repositories;

use App\DTOs\Users\NewUserData;
use App\DTOs\Users\UserProfileData;
use App\Models\User;

final class UserRepository
{
    public function create(NewUserData $data): User
    {
        $user = new User([
            'nickname' => $data->nickname,
            'email' => $data->email,
            'password' => $data->password,
        ]);

        $user->forceFill(['is_admin' => $data->isAdmin])->save();

        return $user;
    }

    public function updateProfile(User $user, UserProfileData $data): User
    {
        $user->fill(['nickname' => $data->nickname, 'email' => $data->email]);

        if ($data->isAdmin !== null) {
            $user->forceFill(['is_admin' => $data->isAdmin]);
        }

        $user->save();

        return $user;
    }

    public function emailExists(string $email): bool
    {
        return User::query()->where('email', $email)->exists();
    }

    /**
     * @param  list<string>  $emails
     * @return array<string, int>
     */
    public function idsByEmail(array $emails): array
    {
        return User::query()->whereIn('email', $emails)->pluck('id', 'email')->all();
    }
}
