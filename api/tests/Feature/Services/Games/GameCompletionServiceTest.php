<?php

declare(strict_types=1);

use App\DTOs\Games\AnswerResult;
use App\DTOs\Games\GameSession;
use App\Enums\GameMode;
use App\Enums\GameStatus;
use App\Models\Category;
use App\Models\Game;
use App\Models\User;
use App\Services\Games\Exceptions\GameNotCompletedException;
use App\Services\Games\GameCompletionService;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

function finishedGame(?int $userId, ?int $categoryId, GameStatus $status = GameStatus::Completed): GameSession
{
    return new GameSession(
        token: (string) Str::uuid(),
        mode: $userId === null ? GameMode::Quick : GameMode::Member,
        userId: $userId,
        categoryId: $categoryId,
        deck: array_fill(0, 10, [1, 2]),
        round: 10,
        score: 700,
        correct: 7,
        status: $status,
    );
}

function completeGame(GameSession $session): ?Game
{
    return app(GameCompletionService::class)->complete($session);
}

it('returns the first row and changes nothing when the same game is saved again', function () {
    $session = finishedGame(User::factory()->create()->id, Category::factory()->create()->id);
    $first = completeGame($session);
    $saved = $first->refresh()->getAttributes();

    $this->travel(1)->hour();
    $second = completeGame($session->withAnswer(new AnswerResult(true, 1, 1, score: 1000, correct: 10, gameCompleted: true)));

    expect($second->is($first))->toBeTrue()
        ->and(Game::query()->sole()->getAttributes())->toBe($saved);
});

it('returns the row of the other request when both save at the same moment', function () {
    $user = User::factory()->create();
    $session = finishedGame($user->id, Category::factory()->create()->id);
    $otherRequest = fn () => DB::table('games')->insertOrIgnore([
        'session_uuid' => $session->token, 'user_id' => $user->id, 'score' => 500, 'correct_answers' => 5, 'completed_at' => now(),
    ]);
    // It saves right after this request looked for the row and found nothing.
    DB::listen(fn (QueryExecuted $query) => str_starts_with($query->sql, 'select * from `games`') ? $otherRequest() : null);

    expect(completeGame($session)->score)->toBe(500)
        ->and(Game::query()->count())->toBe(1);
});

it('rejects a game that is not completed', function (?int $userId) {
    expect(fn () => completeGame(finishedGame($userId, null, GameStatus::Active)))->toThrow(GameNotCompletedException::class)
        ->and(Game::query()->count())->toBe(0);
})->with(['member' => [42], 'guest' => [null]]);

it('does not touch MySQL for a guest', function () {
    $session = finishedGame(null, null);
    DB::enableQueryLog();

    expect(completeGame($session))->toBeNull()
        ->and(DB::getQueryLog())->toBe([]);
});

it('saves nothing when the member deleted the account', function () {
    $user = User::factory()->create();
    $session = finishedGame($user->id, Category::factory()->create()->id);
    $user->delete();

    expect(completeGame($session))->toBeNull()
        ->and(Game::query()->count())->toBe(0);
});

it('does not hide a database error when the member still exists', function () {
    completeGame(finishedGame(User::factory()->create()->id, categoryId: 999_999_999));
})->throws(QueryException::class, 'a foreign key constraint fails');
