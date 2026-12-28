<?php

declare(strict_types=1);

namespace App\Repositories;

use App\DTOs\Users\NewUserData;
use App\DTOs\Users\UserProfileData;
use App\Models\User;
use Illuminate\Support\Str;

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

    /**
     * A passwordless account that can only sign in with GitHub. Never an administrator.
     */
    public function createFromGithub(string $githubId, string $email, string $nickname): User
    {
        $user = new User(['nickname' => $nickname, 'email' => $email, 'password' => null, 'github_id' => $githubId]);
        $user->forceFill(['is_admin' => false])->save();

        return $user;
    }

    /**
     * Removes the password and replaces the "remember me" token, so neither can sign in any more.
     */
    public function linkToGithub(User $user, string $githubId): void
    {
        $user->forceFill(['github_id' => $githubId, 'password' => null, 'remember_token' => Str::random(60)])->save();
    }

    public function findByGithubId(string $githubId): ?User
    {
        return User::query()->where('github_id', $githubId)->first();
    }

    public function findByEmail(string $email): ?User
    {
        return User::query()->where('email', $email)->first();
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

    public function updateNickname(User $user, string $nickname): User
    {
        $user->update(['nickname' => $nickname]);

        return $user;
    }

    /**
     * `password` is plain text; the model hashes it.
     */
    public function updatePassword(User $user, string $password): void
    {
        $user->update(['password' => $password]);
    }

    public function delete(User $user): void
    {
        $user->delete();
    }

    public function exists(int $userId): bool
    {
        return User::query()->whereKey($userId)->exists();
    }

    /**
     * @param  list<int>  $userIds
     * @return array<int, string>
     */
    public function nicknamesById(array $userIds): array
    {
        return User::query()->whereKey($userIds)->pluck('nickname', 'id')->all();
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
