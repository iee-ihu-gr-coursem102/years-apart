<?php

declare(strict_types=1);

namespace App\DTOs\Games;

use App\Models\Artifact;

/**
 * The state of a game together with the two artifacts of the current round, in the order of the pair.
 */
final readonly class GameRound
{
    /**
     * @param  list<Artifact>  $artifacts
     * @param  list<string>  $nextImageUrls  empty until the round is answered, and in the final round
     */
    public function __construct(
        public GameSessionState $state,
        public array $artifacts,
        public array $nextImageUrls,
    ) {}
}
