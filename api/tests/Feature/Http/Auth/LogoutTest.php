<?php

declare(strict_types=1);

use App\Models\User;

it('destroys the session, so it no longer signs the player in', function () {
    User::factory()->create(['email' => 'ada@example.com']);
    $session = sessionIdOf(fromSpa()->postJson('/api/login', ['email' => 'ada@example.com', 'password' => 'password']));

    $response = fromSpa($session)->postJson('/api/logout')->assertNoContent();

    expect(sessionIdOf($response))->not->toBe($session);
    fromSpa($session)->getJson('/api/user')->assertUnauthorized();
});

it('returns 401 when nobody is signed in', function () {
    fromSpa()->postJson('/api/logout')->assertUnauthorized()->assertExactJson(['message' => 'Unauthenticated.']);
});
