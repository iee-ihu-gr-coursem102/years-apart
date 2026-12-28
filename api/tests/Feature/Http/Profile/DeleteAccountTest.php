<?php

declare(strict_types=1);

use App\Models\Game;
use App\Models\User;
use Illuminate\Support\Facades\DB;

it('deletes the account, its games and its sessions, and nothing of other players', function () {
    config(['session.driver' => 'database']);
    $user = User::factory()->create(['email' => 'ada@example.com']);
    $other = User::factory()->create();
    Game::factory()->count(2)->for($user)->create();
    $otherGame = Game::factory()->for($other)->create();
    DB::table('sessions')->insert(['id' => 'other', 'user_id' => $other->id, 'payload' => '', 'last_activity' => time()]);
    $credentials = ['email' => 'ada@example.com', 'password' => 'password'];
    $session = sessionIdOf(fromSpa()->postJson('/api/login', $credentials));
    $elsewhere = sessionIdOf(fromSpa()->postJson('/api/login', $credentials));

    $response = fromSpa($session)->deleteJson('/api/profile', ['current_password' => 'password'])->assertNoContent();

    expect(User::pluck('id')->all())->toBe([$other->id])
        ->and(Game::pluck('id')->all())->toBe([$otherGame->id])
        ->and(DB::table('sessions')->whereNotNull('user_id')->pluck('id')->all())->toBe(['other'])
        ->and(sessionIdOf($response))->not->toBe($session);
    fromSpa($session)->getJson('/api/me')->assertUnauthorized();
    fromSpa($elsewhere)->getJson('/api/me')->assertUnauthorized();
    fromSpa()->postJson('/api/login', $credentials)->assertUnauthorized();
});

it('deletes a GitHub-only account without a password', function () {
    $user = User::factory()->githubOnly()->has(Game::factory())->create();

    fromSpa()->actingAs($user)->deleteJson('/api/profile')->assertNoContent();

    expect(User::count())->toBe(0)->and(Game::count())->toBe(0);
    $this->assertGuest('web');
});

it('returns 422 and deletes nothing when the current password is wrong or missing', function (array $input, string $message) {
    $user = User::factory()->has(Game::factory())->create();

    $this->actingAs($user)->deleteJson('/api/profile', $input)
        ->assertUnprocessable()->assertOnlyInvalid(['current_password' => $message]);

    expect(User::count())->toBe(1)->and(Game::count())->toBe(1);
})->with([
    'wrong' => [['current_password' => 'wrong'], 'The password is incorrect.'],
    'missing' => [[], 'required'],
]);

it('returns 401 when nobody is signed in', function () {
    User::factory()->create();

    $this->deleteJson('/api/profile', ['current_password' => 'password'])->assertUnauthorized();

    expect(User::count())->toBe(1);
});
