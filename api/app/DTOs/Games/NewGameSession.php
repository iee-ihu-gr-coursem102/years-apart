<?php

declare(strict_types=1);

namespace App\DTOs\Games;

use App\Enums\GameMode;

/**
 * The details of a game to start. Members choose one category. Guests have none (null) and play with mixed categories.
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
