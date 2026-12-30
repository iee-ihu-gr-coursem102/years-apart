<?php

declare(strict_types=1);

use App\Models\Artifact;
use App\Models\User;
use App\Services\Games\GameService;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Route;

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

it('does not let a guest choose a category', function (string $field, ?string $value) {
    $category = categoryWithArtifacts();

    $this->postJson('/api/games', [$field => $value ?? $category->slug])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([$field => 'Guests cannot choose a category.']);
})->with(['category_slug', 'category_id'])->with(['a playable category' => null, 'all' => 'all']);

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

it('starts a member game with all the playable categories', function (array $body) {
    $playable = [categoryWithArtifacts()->id, categoryWithArtifacts()->id];
    $notPlayable = categoryWithArtifacts(19)->id;
    $user = User::factory()->create();
    // 11 artifacts of each category have the same year, so one category has at most 9 pairs and cannot fill the game alone.
    Artifact::query()->whereIn('category_id', $playable)->where('year', '<', 85)->update(['year' => -190]);

    $token = $this->actingAs($user)->postJson('/api/games', $body)->assertCreated()->json('data.session_token');

    $game = Redis::hgetall("game:session:{$token}");
    $categoryOf = Artifact::query()->pluck('category_id', 'id');
    $pairs = array_map(fn (array $pair): array => [$categoryOf[$pair[0]], $categoryOf[$pair[1]]], json_decode($game['deck'], true));
    expect($game)->toMatchArray(['mode' => 'member', 'user_id' => (string) $user->id, 'category_id' => ''])
        ->and($pairs)->toHaveCount(10)
        ->and(array_column($pairs, 0))->toBe(array_column($pairs, 1))
        ->and(array_column($pairs, 0))->toContain(...$playable)->not->toContain($notPlayable);
})->with([
    'all' => [['category_slug' => 'all']],
    'null' => [['category_slug' => null]],
    'no category' => [[]],
]);

it('rejects a member category that does not exist', function (array $body) {
    categoryWithArtifacts();

    $this->actingAs(User::factory()->create())->postJson('/api/games', $body)
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('category_slug');
})->with([
    'unknown' => [['category_slug' => 'spaceships']],
    'not text' => [['category_slug' => ['paintings']]],
]);

it('does not start a member game in a category with 19 approved artifacts', function () {
    $category = categoryWithArtifacts(19);

    $this->actingAs(User::factory()->create())->postJson('/api/games', ['category_slug' => $category->slug])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['category_slug' => 'This category does not exist or cannot be played.']);
});

it('returns 422 when the category stops being playable after the validation', function () {
    Route::post('/api/test-start', fn () => app(GameService::class)->start(User::factory()->create()->id, 'paintings'));

    $this->postJson('/api/test-start')->assertUnprocessable()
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
