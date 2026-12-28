<?php

declare(strict_types=1);

namespace App\Services\Dataset;

use App\DTOs\Dataset\SampleGame;
use App\DTOs\Users\NewUserData;
use Ramsey\Uuid\Uuid;

/**
 * The fixed local-only accounts and completed games created by `dev:seed`.
 */
final class SampleMembers
{
    public const string ADMIN_EMAIL = 'admin@yearsapart.test';

    public const string PASSWORD = 'password123';

    /**
     * Games per member: [category slug, correct answers, days ago].
     */
    private const array GAMES = [
        'maria@yearsapart.test' => [
            ['paintings', 9, 1], ['sculptures', 8, 2], ['costumes', 7, 4], ['ceramics', 6, 7], ['costumes', 9, 11], ['paintings', 10, 15],
        ],
        'nikos@yearsapart.test' => [
            ['sculptures', 7, 1], ['costumes', 5, 3], ['ceramics', 8, 6], ['paintings', 4, 10],
        ],
        'eleni@yearsapart.test' => [
            ['ceramics', 10, 2], ['sculptures', 6, 9],
        ],
    ];

    /**
     * @return list<NewUserData>
     */
    public function accounts(): array
    {
        return [
            new NewUserData('Admin', self::ADMIN_EMAIL, self::PASSWORD, isAdmin: true),
            new NewUserData('Maria', 'maria@yearsapart.test', self::PASSWORD, isAdmin: false),
            new NewUserData('Nikos', 'nikos@yearsapart.test', self::PASSWORD, isAdmin: false),
            new NewUserData('Eleni', 'eleni@yearsapart.test', self::PASSWORD, isAdmin: false),
        ];
    }

    /**
     * The session UUIDs are derived from the member and position, so seeding again never adds a game twice.
     *
     * If the dataset does not have the category of a game, its first category is used.
     *
     * @param  non-empty-array<string, int>  $categoryIds  Keyed by slug.
     * @return list<SampleGame>
     */
    public function gamesFor(string $email, int $userId, array $categoryIds): array
    {
        $games = self::GAMES[$email] ?? [];

        return array_map(fn (array $game, int $position): SampleGame => new SampleGame(
            sessionUuid: Uuid::uuid5(Uuid::NAMESPACE_URL, "{$email}/games/{$position}")->toString(),
            userId: $userId,
            categoryId: $categoryIds[$game[0]] ?? array_first($categoryIds),
            correctAnswers: $game[1],
            completedAt: now()->subDays($game[2]),
        ), $games, array_keys($games));
    }
}
