<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\DB;

it('destroys the session, so it no longer signs the player in', function () {
    User::factory()->create(['email' => 'ada@example.com']);
    $session = sessionIdOf(fromSpa()->postJson('/api/login', ['email' => 'ada@example.com', 'password' => 'password']));

    $response = fromSpa($session)->postJson('/api/logout')->assertNoContent();

    expect(sessionIdOf($response))->not->toBe($session);
    fromSpa($session)->getJson('/api/me')->assertUnauthorized();
});

it('leaves no session that belongs to the player', function () {
    config(['session.driver' => 'database']);
    User::factory()->create(['email' => 'ada@example.com']);
    $session = sessionIdOf(fromSpa()->postJson('/api/login', ['email' => 'ada@example.com', 'password' => 'password']));

    fromSpa($session)->postJson('/api/logout')->assertNoContent();

    expect(DB::table('sessions')->whereNotNull('user_id')->count())->toBe(0);
});

it('returns 401 when nobody is signed in', function () {
    fromSpa()->postJson('/api/logout')->assertUnauthorized()->assertExactJson(['message' => 'Unauthenticated.']);
});
