<?php

declare(strict_types=1);

namespace App\Enums;

enum GameMode: string
{
    /** Quick Play: a guest, always with all categories. */
    case Quick = 'quick';

    /** A signed-in player. */
    case Member = 'member';
}
