<?php

declare(strict_types=1);

use App\Models\Artifact;
use App\Models\Game;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Sleep;

const HIDDEN_FIELDS = ['answered', 'correct', 'current_pair', 'round', 'score', 'session_token', 'status', 'total_rounds'];

it('plays a guest game of 10 rounds and saves nothing in MySQL', function () {
    categoryWithArtifacts();
    $game = $this->postJson('/api/games');
    $url = "/api/games/{$game->json('data.session_token')}";
    $seen = [];

    foreach (range(1, 10) as $round) {
        $seen = [...$seen, ...$game->json('data.current_pair.*.id')];
        expect(array_keys($game->json('data')))->toEqualCanonicalizing(HIDDEN_FIELDS)
            ->and($game->json('data.current_pair.*'))->each->toHaveKeys(['id', 'title', 'image_url'])->toHaveCount(3);

        $answer = $this->postJson("{$url}/answer", ['artifact_id' => artifactIn($game, older: $round <= 7)])->assertOk();
        expect($answer->json('data'))->toMatchArray([
            'round' => $round,
            'is_correct' => $round <= 7,
            'score' => min($round, 7) * 100,
            'correct' => min($round, 7),
            'status' => $round === 10 ? 'completed' : 'active',
        ]);

        if ($round < 10) {
            $game = $this->postJson("{$url}/next")->assertOk()->assertJsonPath('data.round', $round + 1);
            expect($game->json('data.current_pair.*.image_url'))->toBe($answer->json('data.next_image_urls'));
        }
    }

    expect($answer->json('data.next_image_urls'))->toBe([])
        ->and(array_unique($seen))->toHaveCount(20)
        ->and(Game::query()->count())->toBe(0);
});

it('plays a member game of 10 rounds and saves it once in MySQL', function (bool $allCategories) {
    $category = categoryWithArtifacts();
    categoryWithArtifacts();
    $user = User::factory()->create();
    $game = $this->actingAs($user)->postJson('/api/games', ['category_slug' => $allCategories ? 'all' : $category->slug]);
    $token = $game->json('data.session_token');

    foreach (range(1, 10) as $round) {
        $body = ['artifact_id' => artifactIn($game)];
        $this->postJson("/api/games/{$token}/answer", $body)->assertOk();
        $game = $round < 10 ? $this->postJson("/api/games/{$token}/next")->assertOk() : $game;
    }
    $this->postJson("/api/games/{$token}/answer", $body)->assertOk()->assertJsonPath('data.status', 'completed');

    expect(Game::query()->sole())
        ->session_uuid->toBe($token)
        ->user_id->toBe($user->id)
        ->category_id->toBe($allCategories ? null : $category->id)
        ->score->toBe(1000)
        ->correct_answers->toBe(10);
    $this->getJson('/api/dashboard')->assertOk()
        ->assertJsonPath('data.stats.total_points', 1000)
        ->assertJsonPath('data.recent_games.0.category', $allCategories ? null : $category->only(['slug', 'name']));
})->with(['one category' => false, 'all categories' => true]);

it('reveals both artifacts after the answer', function (bool $older) {
    categoryWithArtifacts();
    $game = $this->postJson('/api/games');
    $chosen = artifactIn($game, $older);

    $answer = $this->postJson("/api/games/{$game->json('data.session_token')}/answer", ['artifact_id' => $chosen])->assertOk();

    $fields = ['id', 'title', 'image_url', 'year', 'material', 'description', 'data_provider', 'rights_url', 'source_url'];
    expect($answer->json('data.next_image_urls'))->toHaveCount(2)->each->toBeString();
    $answer->assertExactJson(['data' => [
        ...$game->json('data'),
        'score' => $older ? 100 : 0,
        'correct' => $older ? 1 : 0,
        'answered' => true,
        'is_correct' => $older,
        'correct_artifact_id' => artifactIn($game),
        'chosen_artifact_id' => $chosen,
        'revealed_artifacts' => array_map(
            fn (int $id): array => Artifact::query()->find($id)->only($fields),
            $game->json('data.current_pair.*.id'),
        ),
        'next_image_urls' => $answer->json('data.next_image_urls'),
    ]]);
})->with(['correct' => [true], 'wrong' => [false]]);

it('continues after a page refresh, before and after the answer', function () {
    categoryWithArtifacts();
    $game = $this->postJson('/api/games');
    $url = "/api/games/{$game->json('data.session_token')}";

    $this->getJson($url)->assertOk()->assertExactJson($game->json());

    $answer = $this->postJson("{$url}/answer", ['artifact_id' => artifactIn($game, older: false)]);
    $this->getJson($url)->assertOk()->assertExactJson($answer->json());
});

it('returns the first result again when the round is answered twice', function () {
    categoryWithArtifacts();
    $game = $this->postJson('/api/games');
    $url = "/api/games/{$game->json('data.session_token')}/answer";
    $first = $this->postJson($url, ['artifact_id' => artifactIn($game, older: false)]);

    $this->postJson($url, ['artifact_id' => artifactIn($game)])->assertOk()->assertExactJson($first->json());
});

it('rejects an artifact that is missing, invalid or not in the current pair', function (mixed $artifactId) {
    categoryWithArtifacts();
    $game = $this->postJson('/api/games');
    $foreignId = Artifact::query()->whereKeyNot($game->json('data.current_pair.*.id'))->value('id');

    $response = $this->postJson("/api/games/{$game->json('data.session_token')}/answer", [
        'artifact_id' => $artifactId === 'foreign' ? $foreignId : $artifactId,
    ]);

    $response->assertUnprocessable()->assertJsonValidationErrorFor('artifact_id')->assertJsonMissingPath('data');
})->with(['missing' => [null], 'text' => ['vase'], 'list' => [[1]], 'other round' => ['foreign']]);

it('goes to the next round only after an answer', function () {
    categoryWithArtifacts();
    $game = $this->postJson('/api/games');

    $this->postJson("/api/games/{$game->json('data.session_token')}/next")
        ->assertConflict()->assertJsonPath('message', 'Answer the current round first.');
});

it('has no next round after the game is completed', function () {
    categoryWithArtifacts();
    $game = $this->postJson('/api/games');
    $token = $game->json('data.session_token');
    Redis::hset("game:session:{$token}", 'status', 'completed');

    $this->postJson("/api/games/{$token}/next")
        ->assertConflict()->assertJsonPath('message', 'This game is already completed.');
});

it('returns 404 for a game that does not exist or has expired', function (string $method, string $path) {
    categoryWithArtifacts();
    $token = $this->postJson('/api/games')->json('data.session_token');
    Redis::del("game:session:{$token}");

    foreach ([$token, 'not-a-token'] as $missing) {
        $this->json($method, "/api/games/{$missing}{$path}", ['artifact_id' => 1])
            ->assertNotFound()->assertJsonPath('message', 'This game does not exist or has expired.');
    }
})->with(['read' => ['GET', ''], 'answer' => ['POST', '/answer'], 'next' => ['POST', '/next']]);

it('returns 403 for the game of another member', function (string $method, string $path) {
    $body = ['category_slug' => categoryWithArtifacts()->slug];
    $game = $this->actingAs(User::factory()->create())->postJson('/api/games', $body);

    asAnotherMember()->json($method, "/api/games/{$game->json('data.session_token')}{$path}", ['artifact_id' => artifactIn($game)])
        ->assertForbidden()->assertJsonPath('message', 'This game belongs to another player.')->assertJsonMissingPath('data');
})->with(['read' => ['GET', ''], 'answer' => ['POST', '/answer'], 'next' => ['POST', '/next']]);

it('returns 409 while another request for the same game is still running', function (string $path) {
    Sleep::fake(syncWithCarbon: true);
    categoryWithArtifacts();
    $game = $this->postJson('/api/games');
    $token = $game->json('data.session_token');
    Cache::store('redis')->lock("game:lock:{$token}", 5)->get();

    $this->postJson("/api/games/{$token}{$path}", ['artifact_id' => artifactIn($game)])
        ->assertConflict()->assertJsonPath('message', 'Another request for this game is still running. Try again.');
})->with(['/answer', '/next']);
