<?php

declare(strict_types=1);

use App\Models\User;

it('changes only the nickname, whatever else is sent', function () {
    $user = User::factory()->create()->refresh();
    $before = $user->only(['email', 'is_admin', 'password', 'github_id']);

    $this->actingAs($user)->patchJson('/api/profile/nickname', [
        'nickname' => '  Ada  ', 'email' => 'other@example.com', 'is_admin' => true, 'password' => 'changed123', 'github_id' => '99',
    ])->assertOk()->assertExactJson(['data' => ['id' => $user->id, 'nickname' => 'Ada', 'email' => $user->email, 'has_password' => true]]);

    expect($user->fresh()->nickname)->toBe('Ada')
        ->and($user->fresh()->only(['email', 'is_admin', 'password', 'github_id']))->toBe($before);
});

it('returns 422 when the nickname is invalid', function (mixed $nickname, string $message) {
    $user = User::factory()->create(['nickname' => 'Original']);

    $this->actingAs($user)->patchJson('/api/profile/nickname', ['nickname' => $nickname])
        ->assertUnprocessable()->assertOnlyInvalid(['nickname' => $message]);

    expect($user->fresh()->nickname)->toBe('Original');
})->with([
    'empty' => ['', 'required'],
    'only spaces' => ['   ', 'required'],
    'too short' => [' a ', 'at least 2 characters'],
    'too long' => [str_repeat('a', 101), 'greater than 100 characters'],
    'wrong type' => [['Ada'], 'must be a string'],
]);

it('returns 401 when nobody is signed in', function () {
    $this->patchJson('/api/profile/nickname', ['nickname' => 'Ada'])->assertUnauthorized();
});
