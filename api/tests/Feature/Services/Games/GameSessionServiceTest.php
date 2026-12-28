<?php

declare(strict_types=1);

use App\DTOs\Games\GameSessionState;
use App\DTOs\Games\NewGameSession;
use App\Enums\GameMode;
use App\Enums\GameStatus;
use App\Models\Artifact;
use App\Models\Category;
use App\Models\Game;
use App\Models\User;
use App\Services\Games\Exceptions\ArtifactNotInRoundException;
use App\Services\Games\Exceptions\GameAlreadyCompletedException;
use App\Services\Games\Exceptions\GameSessionForbiddenException;
use App\Services\Games\Exceptions\GameSessionNotFoundException;
use App\Services\Games\Exceptions\GuestCategoryNotAllowedException;
use App\Services\Games\Exceptions\MemberCategoryRequiredException;
use App\Services\Games\Exceptions\RoundNotAnsweredException;
use App\Services\Games\GameSessionService;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Sleep;
use Redis as PhpRedis;

/**
 * Ten pairs. In every pair the first artifact is the older one.
 *
 * @return list<array{int, int}>
 */
function gameDeck(): array
{
    $category = Category::factory()->create();
    $create = fn (int $year): int => Artifact::factory()->approved()->for($category)->create(['year' => $year])->id;

    return array_map(fn (int $round): array => [$create(-500 + $round), $create(1500 + $round)], range(1, 10));
}

function games(): GameSessionService
{
    return app(GameSessionService::class);
}

/**
 * @param  list<array{int, int}>  $deck
 */
function startGuestGame(array $deck): GameSessionState
{
    return games()->start(new NewGameSession($deck, GameMode::Quick));
}

/**
 * @param  list<array{int, int}>  $deck
 */
function startMemberGame(array $deck, int $userId = 42): GameSessionState
{
    return games()->start(new NewGameSession($deck, GameMode::Member, $userId, 7));
}

/**
 * @return array<string, string>
 */
function savedGame(string $token): array
{
    return Redis::hgetall("game:session:{$token}");
}

function secondsLeft(string $token): int
{
    return Redis::ttl("game:session:{$token}");
}

/**
 * @param  list<array{int, int}>  $deck
 */
function playUntilFinalAnswer(string $token, array $deck, ?int $userId = null): void
{
    foreach ($deck as $index => [$older]) {
        games()->answer($token, $older, $userId);

        if ($index < 9) {
            games()->next($token, $userId);
        }
    }
}

it('saves a new member game as a Redis hash for one hour', function () {
    $deck = gameDeck();

    $state = startMemberGame($deck);

    expect($state->token)->toBeUuid()
        ->and(Redis::type("game:session:{$state->token}"))->toBe(PhpRedis::REDIS_HASH)
        ->and(savedGame($state->token))->toEqual([
            'mode' => 'member', 'user_id' => '42', 'category_id' => '7', 'round' => '1', 'score' => '0', 'correct' => '0',
            'status' => 'active', 'deck' => json_encode($deck), 'answered' => '0', 'last_result' => '',
        ])
        ->and(secondsLeft($state->token))->toBeGreaterThan(3590)->toBeLessThanOrEqual(3600);
});

it('returns the first round of a new guest game without the pair of any other round', function () {
    $deck = gameDeck();

    $state = startGuestGame($deck);

    expect(get_object_vars($state))->toBe([
        'token' => $state->token, 'mode' => GameMode::Quick, 'categoryId' => null, 'round' => 1, 'totalRounds' => 10, 'score' => 0,
        'correct' => 0, 'status' => GameStatus::Active, 'currentPair' => $deck[0], 'nextPair' => [], 'answered' => false, 'lastResult' => null,
    ]);
});

it('does not let a guest choose a category', function () {
    games()->start(new NewGameSession([[1, 2]], GameMode::Quick, categoryId: 7));
})->throws(GuestCategoryNotAllowedException::class);

it('does not start a member game without a category', function () {
    games()->start(new NewGameSession([[1, 2]], GameMode::Member, 42));
})->throws(MemberCategoryRequiredException::class);

it('does not start a game whose mode does not match the player', function (GameMode $mode, ?int $userId) {
    games()->start(new NewGameSession([[1, 2]], $mode, $userId));
})->with([
    'member without a user' => [GameMode::Member, null],
    'quick game with a user' => [GameMode::Quick, 42],
])->throws(InvalidArgumentException::class);

it('gives 100 points for the older artifact and saves the result', function () {
    $deck = gameDeck();
    $token = startGuestGame($deck)->token;

    $state = games()->answer($token, $deck[0][0], null);

    expect($state->nextPair)->toBe($deck[1])->and(get_object_vars($state->lastResult))->toBe([
        'isCorrect' => true, 'correctArtifactId' => $deck[0][0], 'chosenArtifactId' => $deck[0][0], 'score' => 100, 'correct' => 1, 'gameCompleted' => false,
    ])->and(savedGame($token))->toMatchArray([
        'round' => '1', 'score' => '100', 'correct' => '1', 'answered' => '1', 'status' => 'active', 'deck' => json_encode($deck),
        'last_result' => json_encode(['is_correct' => true, 'correct_artifact_id' => $deck[0][0], 'chosen_artifact_id' => $deck[0][0], 'score' => 100, 'correct' => 1, 'game_completed' => false]),
    ]);
});

it('gives no points for the newer artifact and reveals the older one', function () {
    $deck = gameDeck();
    $token = startGuestGame($deck)->token;

    $result = games()->answer($token, $deck[0][1], null)->lastResult;

    expect($result->isCorrect)->toBeFalse()
        ->and($result->correctArtifactId)->toBe($deck[0][0])
        ->and($result->chosenArtifactId)->toBe($deck[0][1])
        ->and(savedGame($token))->toMatchArray(['score' => '0', 'correct' => '0', 'answered' => '1']);
});

it('finds the older artifact in either position, before and after year 1', function (int $first, int $second, int $olderPosition) {
    $pair = array_map(fn (int $year): int => Artifact::factory()->create(['year' => $year])->id, [$first, $second]);
    $token = startGuestGame([$pair])->token;

    expect(games()->answer($token, $pair[0], null)->lastResult->correctArtifactId)->toBe($pair[$olderPosition]);
})->with([
    'both BCE' => [-400, -478, 1],
    'BCE and CE' => [-100, 100, 0],
    'both CE' => [1900, 1500, 1],
]);

it('returns the first result again when the same round is answered twice', function (int $secondChoice) {
    $deck = gameDeck();
    $token = startGuestGame($deck)->token;
    $first = games()->answer($token, $deck[0][0], null);
    $saved = savedGame($token);

    expect(games()->answer($token, $deck[0][$secondChoice], null))->toEqual($first)
        ->and(savedGame($token))->toBe($saved);
})->with(['same artifact' => [0], 'other artifact' => [1]]);

it('rejects an artifact that is not in the current pair', function () {
    $deck = gameDeck();
    $token = startGuestGame($deck)->token;
    $saved = savedGame($token);

    expect(fn () => games()->answer($token, $deck[1][0], null))->toThrow(ArtifactNotInRoundException::class)
        ->and(savedGame($token))->toBe($saved);
});

it('goes to the next round only after an answer', function () {
    $deck = gameDeck();
    $token = startGuestGame($deck)->token;
    expect(fn () => games()->next($token, null))->toThrow(RoundNotAnsweredException::class);
    games()->answer($token, $deck[0][0], null);

    $state = games()->next($token, null);

    expect($state->round)->toBe(2)
        ->and($state->currentPair)->toBe($deck[1])
        ->and($state->score)->toBe(100)
        ->and(savedGame($token))->toMatchArray(['round' => '2', 'answered' => '0', 'last_result' => '', 'deck' => json_encode($deck)]);
});

it('completes the game with the answer of round 10 and keeps it for five minutes', function () {
    $deck = gameDeck();
    $token = startGuestGame($deck)->token;

    playUntilFinalAnswer($token, $deck);

    $state = games()->snapshot($token, null);
    expect($state->status)->toBe(GameStatus::Completed)
        ->and([$state->round, $state->score, $state->correct])->toBe([10, 1000, 10])
        ->and($state->lastResult->gameCompleted)->toBeTrue()
        ->and(games()->answer($token, $deck[9][1], null))->toEqual($state)
        ->and($state->nextPair)->toBe([])
        ->and(secondsLeft($token))->toBeGreaterThan(290)->toBeLessThanOrEqual(300);
    expect(fn () => games()->next($token, null))->toThrow(GameAlreadyCompletedException::class);
});

it('resumes an answered round with its result', function () {
    $deck = gameDeck();
    $token = startMemberGame($deck)->token;
    $answered = games()->answer($token, $deck[0][1], 42);

    $state = games()->snapshot($token, 42);

    expect($state->answered)->toBeTrue()
        ->and($state)->toEqual($answered)
        ->and($state->currentPair)->toBe($deck[0]);
});

it('restarts the hour with every action of the player', function (Closure $action) {
    $deck = gameDeck();
    $token = startGuestGame($deck)->token;
    games()->answer($token, $deck[0][0], null);
    Redis::expire("game:session:{$token}", 10);

    $action($token, $deck);

    expect(secondsLeft($token))->toBeGreaterThan(3590);
})->with([
    'read' => [fn (string $token) => games()->snapshot($token, null)],
    'repeated answer' => [fn (string $token, array $deck) => games()->answer($token, $deck[0][0], null)],
    'next' => [fn (string $token) => games()->next($token, null)],
]);

it('lets only the owner read or play a member game', function (Closure $action, ?int $stranger) {
    $deck = gameDeck();
    $token = startMemberGame($deck)->token;
    $saved = savedGame($token);

    expect(fn () => $action($token, $deck, $stranger))->toThrow(GameSessionForbiddenException::class)
        ->and(savedGame($token))->toBe($saved);
})->with([
    'read' => [fn (string $token, array $deck, ?int $userId) => games()->snapshot($token, $userId)],
    'answer' => [fn (string $token, array $deck, ?int $userId) => games()->answer($token, $deck[0][0], $userId)],
    'next' => [fn (string $token, array $deck, ?int $userId) => games()->next($token, $userId)],
])->with(['guest' => [null], 'other member' => [43]]);

it('reports a game that does not exist', function (Closure $action) {
    $token = startGuestGame([[1, 2]])->token;
    Redis::del("game:session:{$token}");

    expect(fn () => $action($token))->toThrow(GameSessionNotFoundException::class)
        ->and(savedGame($token))->toBe([]);
})->with([
    'read' => [fn (string $token) => games()->snapshot($token, null)],
    'answer' => [fn (string $token) => games()->answer($token, 1, null)],
    'next' => [fn (string $token) => games()->next($token, null)],
]);

it('waits while another request holds the lock, and changes nothing if it stays taken', function (Closure $action) {
    Sleep::fake(syncWithCarbon: true);
    $deck = gameDeck();
    $token = startGuestGame($deck)->token;
    $saved = savedGame($token);
    $lock = Cache::store('redis')->lock("game:lock:{$token}", 5);
    $lock->get();

    expect(fn () => $action($token, $deck))->toThrow(LockTimeoutException::class)
        ->and(savedGame($token))->toBe($saved);

    $lock->release();
    expect(games()->answer($token, $deck[0][0], null)->score)->toBe(100);
})->with([
    'answer' => [fn (string $token, array $deck) => games()->answer($token, $deck[0][0], null)],
    'next' => [fn (string $token) => games()->next($token, null)],
]);

it('saves a member game in MySQL only when round 10 is answered', function () {
    $this->freezeSecond();
    $user = User::factory()->create();
    $deck = gameDeck();
    $categoryId = Artifact::query()->value('category_id');
    $token = games()->start(new NewGameSession($deck, GameMode::Member, $user->id, $categoryId))->token;

    foreach (range(0, 8) as $index) {
        games()->answer($token, $deck[$index][$index < 7 ? 0 : 1], $user->id);
        games()->next($token, $user->id);
    }
    expect(Game::query()->count())->toBe(0);

    games()->answer($token, $deck[9][1], $user->id);

    expect(Game::query()->sole())
        ->session_uuid->toBe($token)
        ->user_id->toBe($user->id)
        ->category_id->toBe($categoryId)
        ->score->toBe(700)
        ->correct_answers->toBe(7)
        ->total_rounds->toBe(10)
        ->completed_at->toEqual(now());
});

it('never saves a guest game in MySQL', function () {
    $deck = gameDeck();

    playUntilFinalAnswer(startGuestGame($deck)->token, $deck);

    expect(Game::query()->count())->toBe(0);
});

it('saves the game when the final answer is sent again after a database error', function () {
    $user = User::factory()->create();
    $deck = gameDeck();
    $token = games()->start(new NewGameSession($deck, GameMode::Member, $user->id, Artifact::query()->value('category_id')))->token;
    $failures = 1;
    Game::creating(function () use (&$failures): void {
        if ($failures-- > 0) {
            DB::statement('UPDATE table_that_does_not_exist SET a = 1');
        }
    });
    expect(fn () => playUntilFinalAnswer($token, $deck, $user->id))->toThrow(QueryException::class)
        ->and(Game::query()->count())->toBe(0);

    $result = games()->answer($token, $deck[9][0], $user->id);

    expect($result->score)->toBe(1000)
        ->and(Game::query()->sole()->score)->toBe(1000);
});

it('still gives the final result when the member deleted the account during the game', function () {
    $user = User::factory()->create();
    $deck = gameDeck();
    $token = games()->start(new NewGameSession($deck, GameMode::Member, $user->id, Artifact::query()->value('category_id')))->token;
    $user->delete();

    playUntilFinalAnswer($token, $deck, $user->id);

    expect(games()->snapshot($token, $user->id)->lastResult->score)->toBe(1000)
        ->and(Game::query()->count())->toBe(0);
});
