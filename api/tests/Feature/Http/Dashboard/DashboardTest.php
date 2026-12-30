<?php

declare(strict_types=1);

use App\Models\Category;
use App\Models\Game;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * A member with one game for each [correct answers, rounds].
 */
function memberWithGames(array ...$games): User
{
    $user = User::factory()->create();

    foreach ($games as [$correct, $rounds]) {
        Game::factory()->for($user)->create(['score' => $correct * 100, 'correct_answers' => $correct, 'total_rounds' => $rounds]);
    }

    return $user;
}

it('returns 401 when nobody is signed in', function () {
    $this->getJson('/api/dashboard')->assertUnauthorized()->assertExactJson(['message' => 'Unauthenticated.']);
});

it('returns exactly the public fields', function () {
    $user = User::factory()->githubOnly()->admin()->create();
    $category = Category::factory()->create();
    $game = Game::factory()->for($user)->for($category)->create([
        'score' => 700, 'correct_answers' => 7, 'total_rounds' => 10, 'completed_at' => '2026-12-29 18:30:00',
    ]);

    $this->actingAs($user)->getJson('/api/dashboard')->assertOk()->assertExactJson(['data' => [
        'stats' => ['total_games' => 1, 'total_points' => 700, 'accuracy' => 70, 'rank' => 1],
        'recent_games' => [[
            'id' => $game->id,
            'score' => 700,
            'correct_answers' => 7,
            'total_rounds' => 10,
            'category' => ['slug' => $category->slug, 'name' => $category->name],
            'completed_at' => '2026-12-29T18:30:00+00:00',
        ]],
        'leaderboard' => [[
            'rank' => 1,
            'user_id' => $user->id,
            'nickname' => $user->nickname,
            'total_points' => 700,
            'total_games' => 1,
            'accuracy' => 70,
            'is_current_user' => true,
        ]],
    ]]);
});

it('returns empty statistics and the leaderboard to a member without games', function () {
    $player = memberWithGames([5, 10]);

    $response = $this->actingAs(User::factory()->create())->getJson('/api/dashboard')->assertOk();

    expect($response->json('data.stats'))->toBe(['total_games' => 0, 'total_points' => 0, 'accuracy' => 0, 'rank' => null])
        ->and($response->json('data.recent_games'))->toBe([])
        ->and($response->json('data.leaderboard.*.user_id'))->toBe([$player->id])
        ->and($response->json('data.leaderboard.0.is_current_user'))->toBeFalse();
});

it('calculates the accuracy from all the rounds, not from the average of the games', function () {
    $user = memberWithGames([1, 1], [2, 5]);

    $this->actingAs($user)->getJson('/api/dashboard')
        ->assertJsonPath('data.stats', ['total_games' => 2, 'total_points' => 300, 'accuracy' => 50, 'rank' => 1]);
});

it('rounds the accuracy to one decimal', function () {
    $this->actingAs(memberWithGames([2, 3]))->getJson('/api/dashboard')->assertJsonPath('data.stats.accuracy', 66.7);
});

it('returns the last 5 games of the member, newest first', function () {
    $user = User::factory()->create();
    $create = fn (int $day): int => Game::factory()->for($user)->create(['completed_at' => "2026-12-{$day} 12:00:00"])->id;
    [$fourth, $newest, $oldest, $second, $third, $sameTimeAsFourth] = array_map($create, [11, 20, 10, 15, 13, 11]);
    Game::factory()->create(['completed_at' => '2026-12-31 12:00:00']);

    $ids = $this->actingAs($user)->getJson('/api/dashboard')->json('data.recent_games.*.id');

    expect($ids)->toBe([$newest, $second, $third, $sameTimeAsFourth, $fourth])->not->toContain($oldest);
});

it('returns both games with one category and All Categories games', function () {
    $user = User::factory()->create();
    $category = Category::factory()->create();
    Game::factory()->for($user)->for($category)->create(['completed_at' => '2026-12-10 12:00:00']);
    Game::factory()->for($user)->create(['category_id' => null, 'completed_at' => '2026-12-11 12:00:00']);

    $this->actingAs($user)->getJson('/api/dashboard')->assertOk()
        ->assertJsonPath('data.recent_games.*.category', [null, $category->only(['slug', 'name'])]);
});

it('returns no category when the category was deleted after the game', function () {
    $user = memberWithGames([5, 10]);
    Category::query()->delete();

    $this->actingAs($user)->getJson('/api/dashboard')->assertOk()->assertJsonPath('data.recent_games.0.category', null);
});

it('orders the players by points, then accuracy, then games, then account', function () {
    $fewestPoints = memberWithGames([9, 9]);
    $sameAsNext = [memberWithGames([5, 10], [5, 10]), memberWithGames([5, 10], [5, 10])];
    $moreGames = memberWithGames([5, 5], [5, 10], [0, 5]);
    $betterAccuracy = memberWithGames([10, 19]);
    $mostPoints = memberWithGames([11, 100]);

    $response = $this->actingAs($sameAsNext[1])->getJson('/api/dashboard');

    expect($response->json('data.leaderboard.*.user_id'))
        ->toBe([$mostPoints->id, $betterAccuracy->id, $moreGames->id, $sameAsNext[0]->id, $sameAsNext[1]->id, $fewestPoints->id])
        ->and($response->json('data.leaderboard.*.rank'))->toBe([1, 2, 3, 4, 5, 6])
        ->and($response->json('data.leaderboard.*.is_current_user'))->toBe([false, false, false, false, true, false])
        ->and($response->json('data.stats.rank'))->toBe(5);
});

it('sees a very small difference in accuracy', function () {
    $lower = User::factory()->create();
    $higher = User::factory()->create();
    foreach ([[$lower, 200], [$higher, 199]] as [$user, $lastRounds]) {
        Game::factory()->for($user)->count(99)->create(['score' => 100, 'correct_answers' => 1, 'total_rounds' => 200]);
        Game::factory()->for($user)->create(['score' => 100, 'correct_answers' => 1, 'total_rounds' => $lastRounds]);
    }

    $this->actingAs($lower)->getJson('/api/dashboard')->assertJsonPath('data.leaderboard.*.user_id', [$higher->id, $lower->id]);
});

it('shows only the top 10, but gives the real rank to a lower member', function () {
    foreach (range(10, 1) as $correct) {
        memberWithGames([$correct, 10], [1, 10]);
    }
    $last = memberWithGames([1, 10]);

    $response = $this->actingAs($last)->getJson('/api/dashboard');

    expect($response->json('data.stats.rank'))->toBe(11)
        ->and($response->json('data.leaderboard.*.rank'))->toBe(range(1, 10))
        ->and($response->json('data.leaderboard.*.user_id'))->not->toContain($last->id);
});

it('runs the same number of queries for any number of players and games', function () {
    $count = function (User $user): int {
        DB::flushQueryLog();
        $this->actingAs($user)->getJson('/api/dashboard')->assertOk();

        return count(DB::getQueryLog());
    };
    $user = memberWithGames([5, 10]);
    DB::enableQueryLog();
    $before = $count($user);
    Game::factory()->for($user)->count(6)->create();
    Game::factory()->count(12)->create();

    expect($count($user))->toBe($before)->toBe(4);
});
