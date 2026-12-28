<?php

declare(strict_types=1);

namespace App\DTOs\Dashboard;

final readonly class LeaderboardEntry
{
    public function __construct(
        public PlayerStats $stats,
        public string $nickname,
        public bool $isCurrentUser,
    ) {}
}
