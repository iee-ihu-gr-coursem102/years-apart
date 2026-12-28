<?php

declare(strict_types=1);

use App\Models\User;

it('returns only the public fields of the signed-in player', function () {
    $user = User::factory()->githubOnly()->admin()->create();

    $this->actingAs($user)->getJson('/api/user')->assertOk()->assertExactJson(['data' => [
        'id' => $user->id,
        'nickname' => $user->nickname,
        'email' => $user->email,
        'has_password' => false,
    ]]);
});

it('returns 401 when nobody is signed in', function () {
    $this->getJson('/api/user')->assertUnauthorized()->assertExactJson(['message' => 'Unauthenticated.']);
});
