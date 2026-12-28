<?php

declare(strict_types=1);

use App\Models\User;

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function passwordChange(array $overrides = []): array
{
    return ['current_password' => 'password', 'password' => 'new-password', 'password_confirmation' => 'new-password', ...$overrides];
}

it('replaces the password, keeps this browser signed in and signs the others out', function () {
    User::factory()->create(['email' => 'ada@example.com']);
    $old = ['email' => 'ada@example.com', 'password' => 'password'];
    $here = sessionIdOf(fromSpa()->postJson('/api/login', $old));
    $elsewhere = sessionIdOf(fromSpa()->postJson('/api/login', $old));

    fromSpa($here)->patchJson('/api/profile/password', passwordChange())->assertNoContent();

    fromSpa($here)->getJson('/api/me')->assertOk();
    fromSpa($elsewhere)->getJson('/api/me')->assertUnauthorized();
    fromSpa()->postJson('/api/login', $old)->assertUnauthorized();
    fromSpa()->postJson('/api/login', ['email' => 'ada@example.com', 'password' => 'new-password'])->assertOk();
});

it('returns 422 and keeps the password when a field is wrong', function (array $input, string $field, string $message) {
    $user = User::factory()->create()->refresh();

    $this->actingAs($user)->patchJson('/api/profile/password', passwordChange($input))
        ->assertUnprocessable()->assertOnlyInvalid([$field => $message]);

    expect($user->fresh()->password)->toBe($user->password);
})->with([
    'wrong current password' => [['current_password' => 'wrong'], 'current_password', 'The password is incorrect.'],
    'missing current password' => [['current_password' => null], 'current_password', 'required'],
    'short new password' => [['password' => 'short12', 'password_confirmation' => 'short12'], 'password', 'at least 8 characters'],
    'unconfirmed new password' => [['password_confirmation' => 'different1'], 'password', 'confirmation does not match'],
    'missing new password' => [['password' => null], 'password', 'required'],
]);

it('returns 403 for a GitHub-only account, even when the fields are invalid', function (array $input) {
    $user = User::factory()->githubOnly()->create();

    $this->actingAs($user)->patchJson('/api/profile/password', $input)
        ->assertForbidden()
        ->assertJsonPath('message', 'Password management is not available for accounts that sign in with GitHub only.');

    expect($user->fresh()->password)->toBeNull();
})->with(['valid fields' => [passwordChange()], 'no fields' => [[]]]);

it('returns 401 when nobody is signed in', function () {
    $this->patchJson('/api/profile/password', passwordChange())->assertUnauthorized();
});

it('returns 429 after 5 attempts in a minute, counted together with account deletion', function () {
    $user = User::factory()->create();
    foreach (range(1, 4) as $ignored) {
        $this->actingAs($user)->patchJson('/api/profile/password', passwordChange(['current_password' => 'wrong']))->assertUnprocessable();
    }
    $this->actingAs($user)->deleteJson('/api/profile', ['current_password' => 'wrong'])->assertUnprocessable();

    $this->actingAs($user)->patchJson('/api/profile/password', passwordChange())->assertTooManyRequests();
    $this->actingAs($user)->deleteJson('/api/profile', ['current_password' => 'password'])->assertTooManyRequests();
    $this->actingAs(User::factory()->create())->patchJson('/api/profile/password', passwordChange())->assertNoContent();
    expect($user->fresh())->not->toBeNull();
});
