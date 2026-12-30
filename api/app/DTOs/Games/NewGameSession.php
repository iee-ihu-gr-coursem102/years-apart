<?php

declare(strict_types=1);

namespace App\DTOs\Games;

use App\Enums\GameMode;

/**
 * The details of a game to start. `categoryId` is null when the game has all the categories, as in every guest game.
 */
final readonly class NewGameSession
{
    /**
     * @param  list<array{int, int}>  $deck
     */
    public function __construct(
        public array $deck,
        public GameMode $mode,
        public ?int $userId = null,
        public ?int $categoryId = null,
    ) {}
}
