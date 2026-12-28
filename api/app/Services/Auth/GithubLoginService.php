<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\DTOs\Auth\GithubProfile;
use App\Enums\GithubLoginError;
use App\Models\User;
use App\Repositories\SessionRepository;
use App\Repositories\UserRepository;
use App\Services\Auth\Exceptions\GithubLoginException;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Signs a player in with a GitHub account, creating or linking the local account when needed.
 */
final class GithubLoginService
{
    private const int NICKNAME_MIN = 2;

    private const int NICKNAME_MAX = 100;

    public function __construct(
        private readonly UserRepository $users,
        private readonly SessionRepository $sessions,
        private readonly AuthFactory $auth,
    ) {}

    /**
     * The session guard gives the session a new ID on every login.
     *
     * @throws GithubLoginException
     */
    public function login(GithubProfile $profile): User
    {
        $email = mb_strtolower(trim((string) $profile->email));

        if ($email === '') {
            throw new GithubLoginException(GithubLoginError::EmailUnverified);
        }

        $user = DB::transaction(fn (): User => $this->findOrCreate($profile, $email));
        $this->auth->guard('web')->login($user);

        return $user;
    }

    private function findOrCreate(GithubProfile $profile, string $email): User
    {
        $known = $this->users->findByGithubId($profile->id);

        if ($known !== null) {
            return $known;
        }

        $existing = $this->users->findByEmail($email);

        return $existing === null
            ? $this->users->createFromGithub($profile->id, $email, $this->nickname($profile))
            : $this->link($existing, $profile->id, $email);
    }

    /**
     * Local emails are never verified, so whoever chose the password may not own the address. Linking therefore
     * removes the password and ends every session opened with it.
     *
     * MySQL finds "ánna@…" when asked for "anna@…", so the address is compared again here, exactly.
     *
     * @throws GithubLoginException
     */
    private function link(User $user, string $githubId, string $email): User
    {
        if ($user->github_id !== null || mb_strtolower($user->email) !== $email) {
            throw new GithubLoginException(GithubLoginError::AccountConflict);
        }

        $this->users->linkToGithub($user, $githubId);
        $this->sessions->deleteForUser($user->id);

        return $user;
    }

    private function nickname(GithubProfile $profile): string
    {
        foreach ([$profile->name, $profile->username] as $candidate) {
            $nickname = trim(mb_substr(Str::squish((string) $candidate), 0, self::NICKNAME_MAX));

            if (mb_strlen($nickname) >= self::NICKNAME_MIN) {
                return $nickname;
            }
        }

        return 'Player';
    }
}
