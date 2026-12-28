<?php

declare(strict_types=1);

use App\Models\User;

it('signs the player in, whatever the capitals of the email', function () {
    $user = User::factory()->create(['email' => 'ada@example.com']);

    fromSpa()->postJson('/api/login', ['email' => 'ADA@example.com', 'password' => 'password'])
        ->assertOk()
        ->assertExactJson(['data' => [
            'id' => $user->id,
            'nickname' => $user->nickname,
            'email' => 'ada@example.com',
            'has_password' => true,
        ]]);
});

it('gives the session a new ID and drops the old one', function () {
    User::factory()->create(['email' => 'ada@example.com']);
    $before = sessionIdOf(fromSpa()->getJson('/api/user'));

    $after = sessionIdOf(fromSpa($before)->postJson('/api/login', ['email' => 'ada@example.com', 'password' => 'password']));

    expect($after)->not->toBe($before);
    fromSpa($after)->getJson('/api/user')->assertOk();
    fromSpa($before)->getJson('/api/user')->assertUnauthorized();
});

it('returns the same 401 for every kind of wrong credentials', function (string $email, string $password) {
    User::factory()->create(['email' => 'ada@example.com']);
    User::factory()->githubOnly()->create(['email' => 'github@example.com']);

    fromSpa()->postJson('/api/login', ['email' => $email, 'password' => $password])
        ->assertUnauthorized()
        ->assertExactJson(['message' => 'These credentials do not match our records.']);
})->with([
    'wrong password' => ['ada@example.com', 'wrong-password'],
    'unknown email' => ['nobody@example.com', 'password'],
    'account without a password' => ['github@example.com', 'password'],
]);

it('returns 422 when a field is missing or invalid', function (array $input, array $errors) {
    fromSpa()->postJson('/api/login', $input)->assertUnprocessable()->assertOnlyInvalid($errors);
})->with([
    'nothing sent' => [[], ['email' => 'The email field is required.', 'password' => 'The password field is required.']],
    'malformed email' => [['email' => 'ada', 'password' => 'password'], ['email' => 'valid email address']],
    'fields of the wrong type' => [['email' => ['a'], 'password' => ['b']], ['email' => 'must be a string', 'password' => 'must be a string']],
]);

it('returns 400 when the body is not valid JSON', function () {
    fromSpa()->call('POST', '/api/login', server: ['HTTP_ACCEPT' => 'application/json', 'CONTENT_TYPE' => 'application/json'], content: '{"email": ')
        ->assertBadRequest()
        ->assertJsonPath('message', 'The request body is not valid JSON.');
});

it('returns 400 when the request does not come from an allowed origin', function () {
    $this->postJson('/api/login', ['email' => 'ada@example.com', 'password' => 'password'])->assertBadRequest();
});

it('returns 409 when the player is already signed in', function () {
    User::factory()->create(['email' => 'ada@example.com']);
    $credentials = ['email' => 'ada@example.com', 'password' => 'password'];
    $session = sessionIdOf(fromSpa()->postJson('/api/login', $credentials));

    fromSpa($session)->postJson('/api/login', $credentials)->assertConflict();
});

it('returns 429 after 5 attempts in a minute for the same email only', function () {
    foreach (['ada@example.com', 'ADA@example.com', ' ada@example.com', 'áda@example.com', 'ada@example.com'] as $email) {
        fromSpa()->postJson('/api/login', ['email' => $email, 'password' => 'wrong'])->assertUnauthorized();
    }

    fromSpa()->postJson('/api/login', ['email' => 'ada@example.com', 'password' => 'wrong'])->assertTooManyRequests()->assertJsonStructure(['message']);
    fromSpa()->postJson('/api/login', ['email' => 'other@example.com', 'password' => 'wrong'])->assertUnauthorized();
});
