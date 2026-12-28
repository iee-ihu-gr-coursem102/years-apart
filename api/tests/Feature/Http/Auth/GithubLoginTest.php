<?php

declare(strict_types=1);

use App\Models\User;
use GuzzleHttp\Exception\ServerException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Testing\TestResponse;
use Laravel\Socialite\Socialite;
use Laravel\Socialite\Two\User as GithubUser;

/**
 * Return from GitHub as the given GitHub user, using Socialite's fake.
 *
 * @param  array<string, mixed>  $overrides
 */
function returnFromGithub(array $overrides = [], ?string $sessionId = null): TestResponse
{
    Socialite::fake('github', GithubUser::fake([
        'id' => 1001,
        'nickname' => 'ada-l',
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
        ...$overrides,
    ]));

    return fromSpa($sessionId)->get('/auth/github/callback');
}

/**
 * Socialite's real GitHub code with prepared answers from GitHub. Any further request fails, so nothing reaches GitHub.
 */
function configureGithub(Response ...$answers): void
{
    config(['services.github' => [
        'client_id' => 'test-client',
        'client_secret' => 'test-secret',
        'redirect' => 'https://spa.test/auth/github/callback',
        'guzzle' => ['handler' => HandlerStack::create(new MockHandler($answers))],
    ]]);
}

function githubAnswer(array $body): Response
{
    return new Response(200, [], json_encode($body, JSON_THROW_ON_ERROR));
}

describe('redirect', function () {
    it('sends the browser to GitHub and asks for the email permission', function () {
        configureGithub();

        $location = $this->get('/auth/github/redirect')->assertRedirect()->headers->get('Location');

        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
        expect($location)->toStartWith('https://github.com/login/oauth/authorize?')
            ->and($query)->toMatchArray([
                'client_id' => 'test-client',
                'redirect_uri' => 'https://spa.test/auth/github/callback',
                'scope' => 'user:email',
            ])
            ->and($query['state'])->not->toBeEmpty();
    });

    it('goes to the categories when the player is already signed in', function () {
        configureGithub();

        $this->actingAs(User::factory()->create())->get('/auth/github/redirect')->assertRedirect('/categories');
    });

    it('returns to the login page when GitHub is not configured', function () {
        config(['services.github' => ['client_id' => '', 'client_secret' => '', 'redirect' => '']]);

        $this->get('/auth/github/redirect')->assertRedirect('/auth?error=github_unavailable');
    });
});

describe('sign in', function () {
    it('creates a passwordless account for a new player and signs them in', function () {
        $before = sessionIdOf(fromSpa()->get('/'));

        $response = returnFromGithub(['email' => 'Ada@Example.com'], $before)->assertRedirect('/categories');

        $user = User::sole();
        expect($user->only(['github_id', 'email', 'nickname', 'password', 'is_admin']))->toBe([
            'github_id' => '1001', 'email' => 'ada@example.com', 'nickname' => 'Ada Lovelace', 'password' => null, 'is_admin' => false,
        ])->and(sessionIdOf($response))->not->toBe($before);
        fromSpa(sessionIdOf($response))->getJson('/api/user')->assertOk()->assertJsonPath('data.id', $user->id)->assertJsonPath('data.has_password', false);
        fromSpa($before)->getJson('/api/user')->assertUnauthorized();
    });

    it('returns to the same account after a logout, even if the GitHub email and name changed', function () {
        $first = sessionIdOf(returnFromGithub());
        User::sole()->forceFill(['is_admin' => true])->save();
        fromSpa($first)->postJson('/api/logout')->assertNoContent();

        $second = returnFromGithub(['email' => 'new@example.com', 'name' => 'Countess'], $first)->assertRedirect('/categories');

        expect(User::sole()->only(['email', 'nickname', 'is_admin']))->toBe(['email' => 'ada@example.com', 'nickname' => 'Ada Lovelace', 'is_admin' => true])
            ->and(sessionIdOf($second))->not->toBe($first);
        fromSpa(sessionIdOf($second))->getJson('/api/user')->assertOk();
    });

    it('derives a valid nickname', function (?string $name, string $username, string $expected) {
        returnFromGithub(['name' => $name, 'nickname' => $username]);

        expect(User::sole()->nickname)->toBe($expected);
    })->with([
        'no display name' => [null, 'ada-l', 'ada-l'],
        'extra spaces' => ["  Ada \n Lovelace ", 'ada-l', 'Ada Lovelace'],
        'too long' => [str_repeat('é', 150), 'ada-l', str_repeat('é', 100)],
        'both too short' => ['A', 'a', 'Player'],
    ]);
});

describe('linking an email and password account', function () {
    it('removes the password, so the old one no longer signs in', function () {
        $user = User::factory()->create(['email' => 'Ada@example.com', 'nickname' => 'Original']);

        $response = returnFromGithub()->assertRedirect('/categories');

        expect(User::sole()->only(['id', 'github_id', 'password', 'nickname']))
            ->toBe(['id' => $user->id, 'github_id' => '1001', 'password' => null, 'nickname' => 'Original']);
        fromSpa(sessionIdOf($response))->getJson('/api/user')->assertOk()->assertJsonPath('data.has_password', false);
        fromSpa()->postJson('/api/login', ['email' => 'ada@example.com', 'password' => 'password'])->assertUnauthorized();
    });

    it('ends every earlier session and remembered login of the account', function () {
        config(['session.driver' => 'database']);
        $attacker = sessionIdOf(fromSpa()->postJson('/api/register', [
            'nickname' => 'Mallory', 'email' => 'ada@example.com', 'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertCreated());
        $user = User::sole();
        $user->forceFill(['remember_token' => 'attacker-token'])->save();
        $other = User::factory()->create();
        DB::table('sessions')->insert(['id' => 'other', 'user_id' => $other->id, 'payload' => '', 'last_activity' => time()]);

        $owner = sessionIdOf(returnFromGithub());

        expect(DB::table('sessions')->where('user_id', $user->id)->pluck('id')->all())->toBe([$owner])
            ->and(DB::table('sessions')->where('id', 'other')->exists())->toBeTrue()
            ->and($user->refresh()->remember_token)->not->toBe('attacker-token');
        fromSpa($attacker)->getJson('/api/user')->assertUnauthorized();
    });
});

describe('refusals', function () {
    it('never takes over an account that belongs to someone else', function (array $account) {
        $user = User::factory()->create($account);
        $before = $user->refresh()->getAttributes();

        $response = returnFromGithub()->assertRedirect('/auth?error=github_account_conflict');

        expect(User::sole()->getAttributes())->toBe($before);
        fromSpa(sessionIdOf($response))->getJson('/api/user')->assertUnauthorized();
    })->with([
        'linked to another GitHub user' => [['email' => 'ada@example.com', 'github_id' => '2002', 'password' => null]],
        'email that differs only by an accent' => [['email' => 'áda@example.com']],
    ]);

    it('requires a verified primary email', function (array $emails) {
        configureGithub(
            githubAnswer(['access_token' => 'token']),
            githubAnswer(['id' => 1001, 'node_id' => 'n', 'login' => 'ada-l', 'name' => 'Ada', 'email' => 'ada@example.com', 'avatar_url' => '']),
            githubAnswer($emails),
        );

        $this->withSession(['state' => 'abc'])->get('/auth/github/callback?code=1&state=abc')
            ->assertRedirect('/auth?error=github_email_unverified');

        expect(User::count())->toBe(0);
        $this->assertGuest('web');
    })->with([
        'primary email not verified' => [[['email' => 'ada@example.com', 'primary' => true, 'verified' => false]]],
        'only a secondary email verified' => [[['email' => 'other@example.com', 'primary' => false, 'verified' => true]]],
        'no email' => [[]],
    ]);

    it('signs in through the real GitHub code when the primary email is verified', function () {
        configureGithub(
            githubAnswer(['access_token' => 'token']),
            githubAnswer(['id' => 1001, 'node_id' => 'n', 'login' => 'ada-l', 'name' => null, 'email' => null, 'avatar_url' => '']),
            githubAnswer([['email' => 'private@example.com', 'primary' => true, 'verified' => true]]),
        );

        $this->withSession(['state' => 'abc'])->get('/auth/github/callback?code=1&state=abc')->assertRedirect('/categories');

        expect(User::sole()->only(['github_id', 'email', 'nickname']))->toBe(['github_id' => '1001', 'email' => 'private@example.com', 'nickname' => 'ada-l']);
    });

    it('returns to the login page when the player cancels on GitHub', function () {
        $this->get('/auth/github/callback?error=access_denied&state=abc')->assertRedirect('/auth?error=github_cancelled');
    });

    it('returns to the login page when the login attempt is forged or expired', function () {
        configureGithub();

        $this->withSession(['state' => 'abc'])->get('/auth/github/callback?code=1&state=other')->assertRedirect('/auth?error=github_failed');

        expect(User::count())->toBe(0);
    });

    it('returns to the login page when GitHub is down', function () {
        Exceptions::fake();
        configureGithub(new Response(503));

        $this->withSession(['state' => 'abc'])->get('/auth/github/callback?code=1&state=abc')->assertRedirect('/auth?error=github_failed');

        expect(User::count())->toBe(0);
        $this->assertGuest('web');
        Exceptions::assertReported(ServerException::class);
    });
});
