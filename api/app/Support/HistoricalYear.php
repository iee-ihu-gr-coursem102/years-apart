<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Formats a signed year for display: negative = BCE, positive = CE.
 */
final class HistoricalYear
{
    public static function format(int $year): string
    {
        return $year < 0 ? abs($year).' BCE' : $year.' CE';
    }
}
