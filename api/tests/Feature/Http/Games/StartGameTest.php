<?php

declare(strict_types=1);

use App\Models\Artifact;
use App\Models\User;
use Illuminate\Support\Facades\Redis;

it('starts a guest game and returns only the public fields of round 1', function (array $body) {
    categoryWithArtifacts();

    $response = $this->postJson('/api/games', $body)->assertCreated();

    $pair = array_map(
        fn (int $id): array => Artifact::query()->find($id)->only(['id', 'title', 'image_url']),
        $response->json('data.current_pair.*.id'),
    );
    expect($response->json('data.session_token'))->toBeUuid()->and($pair)->toHaveCount(2);
    $response->assertExactJson(['data' => [
        'session_token' => $response->json('data.session_token'),
        'round' => 1,
        'total_rounds' => 10,
        'score' => 0,
        'correct' => 0,
        'status' => 'active',
        'answered' => false,
        'current_pair' => $pair,
    ]]);
})->with(['no body' => [[]], 'null category' => [['category_slug' => null, 'category_id' => null]]]);

it('does not let a guest choose a category', function (string $field) {
    $category = categoryWithArtifacts();

    $this->postJson('/api/games', [$field => $category->slug])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([$field => 'Guests cannot choose a category.']);
})->with(['category_slug', 'category_id']);

it('uses only playable categories in a guest game', function () {
    $playable = categoryWithArtifacts(20);
    categoryWithArtifacts(19);

    $token = $this->postJson('/api/games')->assertCreated()->json('data.session_token');

    $deck = json_decode(Redis::hget("game:session:{$token}", 'deck'), true);
    expect(Artifact::query()->findMany(array_merge(...$deck))->pluck('category_id')->unique()->all())->toBe([$playable->id]);
});

it('starts a member game with artifacts of the chosen category only', function () {
    $category = categoryWithArtifacts();
    categoryWithArtifacts();
    $user = User::factory()->create();

    $token = $this->actingAs($user)->postJson('/api/games', ['category_slug' => $category->slug])
        ->assertCreated()->json('data.session_token');

    $game = Redis::hgetall("game:session:{$token}");
    expect($game)->toMatchArray(['mode' => 'member', 'user_id' => (string) $user->id, 'category_id' => (string) $category->id])
        ->and(Artifact::query()->findMany(array_merge(...json_decode($game['deck'], true)))->pluck('category_id')->unique()->all())
        ->toBe([$category->id]);
});

it('recognises the member from the session cookie', function () {
    $category = categoryWithArtifacts();
    $user = User::factory()->create();
    $session = sessionIdOf(fromSpa()->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])->assertOk());

    $token = fromSpa($session)->postJson('/api/games', ['category_slug' => $category->slug])
        ->assertCreated()->json('data.session_token');

    expect(Redis::hget("game:session:{$token}", 'user_id'))->toBe((string) $user->id);
    fromSpa($session)->getJson("/api/games/{$token}")->assertOk();
    fromSpa()->getJson("/api/games/{$token}")->assertForbidden();
});

it('requires a member to choose one category', function (array $body) {
    categoryWithArtifacts();

    $this->actingAs(User::factory()->create())->postJson('/api/games', $body)
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('category_slug');
})->with([
    'nothing' => [[]],
    'null' => [['category_slug' => null]],
    'all' => [['category_slug' => 'all']],
    'unknown' => [['category_slug' => 'spaceships']],
    'not text' => [['category_slug' => ['paintings']]],
]);

it('does not start a member game in a category with 19 approved artifacts', function () {
    $category = categoryWithArtifacts(19);

    $this->actingAs(User::factory()->create())->postJson('/api/games', ['category_slug' => $category->slug])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['category_slug' => 'This category does not exist or cannot be played.']);
});

it('returns 409 when the artifacts cannot fill 10 rounds', function () {
    $category = categoryWithArtifacts();
    Artifact::query()->update(['year' => 1900]);

    $this->postJson('/api/games')->assertConflict()->assertExactJson(['message' => 'Not enough valid artifact pairs.']);
    $this->actingAs(User::factory()->create())->postJson('/api/games', ['category_slug' => $category->slug])->assertConflict();
});

it('returns 409 when there is no playable category', function () {
    $this->postJson('/api/games')->assertConflict();
});

it('allows 20 new guest games per minute from the same IP address', function () {
    categoryWithArtifacts();
    foreach (range(1, 20) as $ignored) {
        $this->postJson('/api/games')->assertCreated();
    }

    $this->postJson('/api/games')->assertTooManyRequests()->assertJsonPath('message', 'Too Many Attempts.');

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.7'])->postJson('/api/games')->assertCreated();
    $this->travel(61)->seconds();
    $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])->postJson('/api/games')->assertCreated();
});

it('counts the new games of members per account', function () {
    $body = ['category_slug' => categoryWithArtifacts()->slug];
    $this->actingAs(User::factory()->create());
    foreach (range(1, 20) as $ignored) {
        $this->postJson('/api/games', $body)->assertCreated();
    }

    $this->postJson('/api/games', $body)->assertTooManyRequests();
    asAnotherMember()->postJson('/api/games', $body)->assertCreated();
});
