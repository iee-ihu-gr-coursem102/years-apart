<?php

declare(strict_types=1);

namespace App\Repositories;

use App\DTOs\Games\AnswerResult;
use App\DTOs\Games\GameSession;
use App\Enums\GameMode;
use App\Enums\GameStatus;
use Illuminate\Support\Facades\Redis;

/**
 * Games in progress. Each one is a Redis hash that expires on its own. Redis has no null, so null is saved as ''.
 */
final class GameSessionRepository
{
    public function find(string $token): ?GameSession
    {
        $hash = Redis::hgetall($this->key($token));

        return $hash === [] ? null : $this->fromHash($token, $hash);
    }

    /**
     * Saves the values and the expiry time in one transaction, so a game can never stay in Redis forever.
     */
    public function save(GameSession $session): void
    {
        Redis::transaction(function ($redis) use ($session): void {
            $redis->hMSet($this->key($session->token), $this->toHash($session));
            $redis->expire($this->key($session->token), $this->lifetime($session));
        });
    }

    /**
     * Restarts the hour of an active game. A completed game keeps its own, short time.
     */
    public function keepAlive(GameSession $session): void
    {
        if (! $session->isCompleted()) {
            Redis::expire($this->key($session->token), $this->lifetime($session));
        }
    }

    private function key(string $token): string
    {
        return "game:session:{$token}";
    }

    private function lifetime(GameSession $session): int
    {
        return config($session->isCompleted() ? 'game.completed_session_ttl' : 'game.session_ttl');
    }

    /**
     * @return array<string, string|int>
     */
    private function toHash(GameSession $session): array
    {
        return [
            'mode' => $session->mode->value,
            'user_id' => $session->userId ?? '',
            'category_id' => $session->categoryId ?? '',
            'round' => $session->round,
            'score' => $session->score,
            'correct' => $session->correct,
            'status' => $session->status->value,
            'deck' => json_encode($session->deck, JSON_THROW_ON_ERROR),
            'answered' => (int) $session->isAnswered(),
            'last_result' => $session->lastResult?->toJson() ?? '',
        ];
    }

    /**
     * @param  array<string, string>  $hash
     */
    private function fromHash(string $token, array $hash): GameSession
    {
        return new GameSession(
            token: $token,
            mode: GameMode::from($hash['mode']),
            userId: $hash['user_id'] === '' ? null : (int) $hash['user_id'],
            categoryId: $hash['category_id'] === '' ? null : (int) $hash['category_id'],
            deck: json_decode($hash['deck'], true, flags: JSON_THROW_ON_ERROR),
            round: (int) $hash['round'],
            score: (int) $hash['score'],
            correct: (int) $hash['correct'],
            status: GameStatus::from($hash['status']),
            lastResult: $hash['last_result'] === '' ? null : AnswerResult::fromJson($hash['last_result']),
        );
    }
}
