<?php

declare(strict_types=1);

namespace App\Services\Europeana;

/**
 * Turns a Europeana date string into a signed year (negative = BCE, positive = CE), or null when no single
 * creation year can be determined reliably. Pure: no framework or I/O.
 */
final class EuropeanaDateParser
{
    /** Widest range, in years, that is still collapsed to its midpoint. */
    private const int MAX_RANGE_SPAN = 50;

    private const string YEAR = '(-?\d{1,4})';

    private const string ERA = '(bce|bc|ce|ad)';

    private const string APPROXIMATION = '/^(?:circa|approx\.?|about|ca\.?|c\.?)\s*(?=-?\d)/u';

    public function parse(?string $raw): ?int
    {
        $text = $this->normalize($raw ?? '');

        if ($text === '') {
            return null;
        }

        $year = $this->parseSingle($text) ?? $this->parseRange($text);

        return $year === 0 ? null : $year;
    }

    /**
     * Lower-case, drop "c."/"circa" prefixes and dots (so "B.C." becomes "bc"), unify dashes and spaces.
     */
    private function normalize(string $raw): string
    {
        $text = mb_strtolower(trim($raw));
        $text = (string) preg_replace(self::APPROXIMATION, '', $text);
        $text = str_replace(['.', '–', '—'], ['', '-', '-'], $text);

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    /**
     * "-478", "478 bc", "ad 1504", "1504 ce", or ISO-like "1504-05" / "1504-05-01".
     */
    private function parseSingle(string $text): ?int
    {
        $pattern = '/^(?:ad )?'.self::YEAR.'(?:-(?:0[1-9]|1[0-2])(?:-\d{2})?)?(?: ?'.self::ERA.')?$/';

        if (preg_match($pattern, $text, $matches) !== 1) {
            return null;
        }

        return $this->applyEra((int) $matches[1], $matches[2] ?? '');
    }

    /**
     * "1500-1510", "480-470 bc", "-300/-700", "100 bc to 50 ad". An era on one side applies to both.
     */
    private function parseRange(string $text): ?int
    {
        $pattern = '/^'.self::YEAR.' ?'.self::ERA.'? ?(?:-|\/|to) ?'.self::YEAR.' ?'.self::ERA.'?$/';

        if (preg_match($pattern, $text, $matches) !== 1) {
            return null;
        }

        $startEra = $matches[2] !== '' ? $matches[2] : ($matches[4] ?? '');
        $endEra = ($matches[4] ?? '') !== '' ? $matches[4] : $matches[2];

        return $this->midpoint($this->applyEra((int) $matches[1], $startEra), $this->applyEra((int) $matches[3], $endEra));
    }

    private function applyEra(int $year, string $era): ?int
    {
        return match ($era) {
            'bc', 'bce' => -abs($year),
            'ad', 'ce' => $year < 0 ? null : $year,
            default => $year,
        };
    }

    /**
     * The middle year of a narrow range (rounded towards the earlier year); null for wide or invalid ranges.
     */
    private function midpoint(?int $start, ?int $end): ?int
    {
        if ($start === null || $end === null || $start === 0 || $end === 0) {
            return null;
        }

        if (abs($start - $end) > self::MAX_RANGE_SPAN) {
            return null;
        }

        return (int) floor(($start + $end) / 2);
    }
}
