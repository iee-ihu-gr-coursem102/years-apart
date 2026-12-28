<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\DTOs\Users\NewUserData;
use App\Models\User;
use App\Services\Users\UserAccountService;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

/**
 * Email and password sign-in through the session guard, which gives the session a new ID on every login.
 */
final class AuthService
{
    public function __construct(
        private readonly UserAccountService $accounts,
        private readonly AuthFactory $auth,
    ) {}

    /**
     * @throws ValidationException when the same email was registered a moment earlier by another request
     */
    public function register(NewUserData $data): User
    {
        try {
            $user = $this->accounts->create($data);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => __('validation.unique', ['attribute' => 'email'])]);
        }

        $this->guard()->login($user);

        return $user;
    }

    /**
     * Wrong password, unknown email and passwordless account all fail the same way, so accounts cannot be discovered.
     *
     * @throws AuthenticationException
     */
    public function login(string $email, string $password): User
    {
        if (! $this->guard()->attempt(['email' => $email, 'password' => $password])) {
            throw new AuthenticationException(__('auth.failed'));
        }

        return $this->guard()->user();
    }

    /**
     * Sanctum keeps its own copy of the user, which would be saved as the owner of the new, empty session.
     */
    public function logout(): void
    {
        $this->guard()->logout();
        $this->auth->guard('sanctum')->forgetUser();
    }

    /**
     * The order matters: logging out saves the user, so doing it after the deletion would insert the account again.
     */
    public function logoutAndDeleteAccount(User $user): void
    {
        $this->logout();
        $this->accounts->delete($user);
    }

    private function guard(): StatefulGuard
    {
        return $this->auth->guard('web');
    }
}
