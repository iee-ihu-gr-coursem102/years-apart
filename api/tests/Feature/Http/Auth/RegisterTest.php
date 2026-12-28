<?php

declare(strict_types=1);

use App\DTOs\Users\NewUserData;
use App\Models\User;
use App\Services\Auth\AuthService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function registration(array $overrides = []): array
{
    return [
        'nickname' => 'Ada',
        'email' => 'ada@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        ...$overrides,
    ];
}

it('creates the account and signs the player in', function () {
    $response = fromSpa()->postJson('/api/register', registration(['nickname' => '  Ada  ', 'email' => ' Ada@Example.COM ']));

    $user = User::sole();
    $data = ['id' => $user->id, 'nickname' => 'Ada', 'email' => 'ada@example.com', 'has_password' => true];
    $response->assertCreated()->assertExactJson(['data' => $data]);
    expect(Hash::check('password123', $user->password))->toBeTrue();
    fromSpa(sessionIdOf($response))->getJson('/api/user')->assertOk()->assertExactJson(['data' => $data]);
});

it('ignores a submitted is_admin field', function () {
    fromSpa()->postJson('/api/register', registration(['is_admin' => true]))->assertCreated();

    expect(User::sole()->is_admin)->toBeFalse();
});

it('returns 422 when the fields are missing', function () {
    fromSpa()->postJson('/api/register')->assertUnprocessable()->assertInvalid([
        'nickname' => 'The nickname field is required.',
        'email' => 'The email field is required.',
        'password' => 'The password field is required.',
    ]);
});

it('returns 422 when a field is invalid', function (array $input, string $field, string $message) {
    fromSpa()->postJson('/api/register', registration($input))->assertUnprocessable()->assertOnlyInvalid([$field => $message]);

    expect(User::count())->toBe(0);
})->with([
    'short nickname' => [['nickname' => ' a '], 'nickname', 'at least 2 characters'],
    'long nickname' => [['nickname' => str_repeat('a', 101)], 'nickname', 'greater than 100 characters'],
    'malformed email' => [['email' => 'ada'], 'email', 'valid email address'],
    'email of the wrong type' => [['email' => ['ada@example.com']], 'email', 'must be a string'],
    'short password' => [['password' => 'short12', 'password_confirmation' => 'short12'], 'password', 'at least 8 characters'],
    'unconfirmed password' => [['password_confirmation' => 'different1'], 'password', 'confirmation does not match'],
]);

it('returns 422 when the email is already registered, whatever its capitals', function (string $email) {
    User::factory()->create(['email' => 'ada@example.com']);

    fromSpa()->postJson('/api/register', registration(['email' => $email]))
        ->assertUnprocessable()
        ->assertOnlyInvalid(['email' => 'The email has already been taken.']);
})->with(['ada@example.com', 'ADA@example.com']);

it('reports a duplicate email as a validation error when two registrations race', function () {
    User::factory()->create(['email' => 'ada@example.com']);

    app(AuthService::class)->register(new NewUserData('Ada', 'ada@example.com', 'password123', false));
})->throws(ValidationException::class, 'The email has already been taken.');

it('returns 409 when the player is already signed in', function () {
    $session = sessionIdOf(fromSpa()->postJson('/api/register', registration()));

    fromSpa($session)->postJson('/api/register', registration(['email' => 'new@example.com']))
        ->assertConflict()
        ->assertJsonPath('message', 'You are already logged in.');
});

it('returns 400 when the request does not come from an allowed origin', function () {
    $this->postJson('/api/register', registration())->assertBadRequest();

    expect(User::count())->toBe(0);
});

it('returns 429 after 10 attempts in a minute', function () {
    foreach (range(1, 10) as $ignored) {
        fromSpa()->postJson('/api/register')->assertUnprocessable();
    }

    fromSpa()->postJson('/api/register')->assertTooManyRequests()->assertJsonStructure(['message']);
});
