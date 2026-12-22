<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Hash;

it('creates a user from command-line arguments', function (string $isAdmin, bool $expected, string $message) {
    $this->artisan('app:create-user', [
        'nickname' => 'curator',
        'email' => 'curator@example.com',
        'password' => 'secret-password',
        'is_admin' => $isAdmin,
    ])
        ->expectsOutputToContain($message)
        ->assertSuccessful();

    $user = User::query()->where('email', 'curator@example.com')->sole();
    expect($user)
        ->nickname->toBe('curator')
        ->is_admin->toBe($expected)
        ->and(Hash::check('secret-password', $user->password))->toBeTrue();
})->with([
    'administrator' => ['yes', true, 'Administrator [curator@example.com] created.'],
    'regular user' => ['no', false, 'User [curator@example.com] created.'],
    'administrator as true' => ['true', true, 'Administrator [curator@example.com] created.'],
    'regular user as 0' => ['0', false, 'User [curator@example.com] created.'],
]);

it('asks for every missing argument', function () {
    $this->artisan('app:create-user')
        ->expectsQuestion('Nickname', 'curator')
        ->expectsQuestion('Email address', 'curator@example.com')
        ->expectsQuestion('Password', 'secret-password')
        ->expectsConfirmation('Make this user an administrator?', 'yes')
        ->assertSuccessful();

    expect(User::query()->where('email', 'curator@example.com')->sole())
        ->nickname->toBe('curator')
        ->is_admin->toBeTrue();
});

it('asks only for the arguments that are missing', function () {
    $this->artisan('app:create-user', ['nickname' => 'curator', 'email' => 'curator@example.com'])
        ->expectsQuestion('Password', 'secret-password')
        ->expectsConfirmation('Make this user an administrator?', 'no')
        ->assertSuccessful();

    expect(User::query()->where('email', 'curator@example.com')->sole()->is_admin)->toBeFalse();
});

/**
 * In a real terminal Laravel Prompts shows the error and asks the same question again.
 * Under test, Laravel stops at the first invalid answer instead of looping, so this asserts the error is shown.
 */
it('shows the validation error for an invalid prompted answer', function (string $question, string $answer, string $error) {
    $arguments = ['nickname' => 'curator', 'email' => 'curator@example.com', 'password' => 'secret-password', 'is_admin' => 'no'];
    unset($arguments[$question === 'Email address' ? 'email' : 'password']);

    $this->artisan('app:create-user', $arguments)
        ->expectsQuestion($question, $answer)
        ->expectsOutputToContain($error)
        ->assertFailed();

    expect(User::query()->count())->toBe(0);
})->with([
    'invalid email' => ['Email address', 'not-an-email', 'The email field must be a valid email address.'],
    'short password' => ['Password', 'short', 'The password field must be at least 8 characters.'],
]);

it('rejects invalid arguments without creating a user', function (array $overrides, string $error) {
    User::factory()->create(['email' => 'taken@example.com']);
    $arguments = [
        'nickname' => 'curator',
        'email' => 'curator@example.com',
        'password' => 'secret-password',
        'is_admin' => 'yes',
        ...$overrides,
    ];

    $this->artisan('app:create-user', $arguments)
        ->expectsOutputToContain($error)
        ->assertFailed();

    expect(User::query()->count())->toBe(1);
})->with([
    'invalid email' => [['email' => 'not-an-email'], 'The email field must be a valid email address.'],
    'email already used' => [['email' => 'taken@example.com'], 'The email has already been taken.'],
    'short password' => [['password' => 'short'], 'The password field must be at least 8 characters.'],
    'nickname too long' => [['nickname' => str_repeat('a', 101)], 'The nickname field must not be greater than 100 characters.'],
    'unrecognised is_admin' => [['is_admin' => 'maybe'], 'The is_admin argument must be yes or no.'],
]);
