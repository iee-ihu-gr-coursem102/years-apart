<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\DTOs\Auth\GithubProfile;
use App\Enums\GithubLoginError;
use App\Http\Controllers\Controller;
use App\Services\Auth\Exceptions\GithubLoginException;
use App\Services\Auth\GithubLoginService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Socialite\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Symfony\Component\HttpFoundation\RedirectResponse as BaseRedirectResponse;
use Throwable;

/**
 * Full-page browser redirects, so every outcome is a redirect to a page of the React app.
 */
final class GithubController extends Controller
{
    private const string AFTER_LOGIN = '/categories';

    public function redirect(Request $request): BaseRedirectResponse
    {
        if ($request->user('web') !== null) {
            return redirect()->away(self::AFTER_LOGIN);
        }

        if (! $this->isConfigured()) {
            return $this->failed(GithubLoginError::Unavailable);
        }

        return Socialite::driver('github')->scopes(['user:email'])->redirect();
    }

    public function callback(Request $request, GithubLoginService $github): RedirectResponse
    {
        if ($request->query('error') === 'access_denied') {
            return $this->failed(GithubLoginError::Cancelled);
        }

        try {
            $github->login($this->profile());
        } catch (GithubLoginException $exception) {
            return $this->failed($exception->error);
        } catch (Throwable $exception) {
            report_unless($exception instanceof InvalidStateException, $exception);

            return $this->failed(GithubLoginError::Failed);
        }

        return redirect()->away(self::AFTER_LOGIN);
    }

    /**
     * With the user:email scope, Socialite returns the primary email only if GitHub has verified it.
     */
    private function profile(): GithubProfile
    {
        $user = Socialite::driver('github')->user();

        return new GithubProfile((string) $user->getId(), $user->getName(), $user->getNickname(), $user->getEmail());
    }

    private function isConfigured(): bool
    {
        $config = config('services.github');

        return filled($config['client_id']) && filled($config['client_secret']) && filled($config['redirect']);
    }

    private function failed(GithubLoginError $error): RedirectResponse
    {
        return redirect()->away('/auth?error='.$error->value);
    }
}
