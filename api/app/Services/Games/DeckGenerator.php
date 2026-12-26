<?php

declare(strict_types=1);

namespace App\Services\Games;

use App\Services\Games\Exceptions\InsufficientArtifactsException;
use Generator;
use InvalidArgumentException;

/**
 * Builds all the pairs of a game at once. Both artifacts of a pair belong to the same category, are at least the
 * minimum gap apart, and never appear again in the same deck.
 *
 * @phpstan-type Candidate array{id: int, category_id: int, year: int}
 * @phpstan-type Pool array<int, array<int, int>> category ID => (artifact ID => year)
 */
final class DeckGenerator
{
    /**
     * @param  iterable<Candidate>  $candidates
     * @return list<array{int, int}>
     *
     * @throws InsufficientArtifactsException when the candidates cannot give that many valid pairs
     * @throws InvalidArgumentException when the pair count or the minimum gap is below 1
     */
    public function generate(iterable $candidates, int $pairCount, int $minGap): array
    {
        if ($pairCount < 1 || $minGap < 1) {
            throw new InvalidArgumentException('Invalid deck configuration.');
        }

        $pool = $this->groupByCategory($candidates);
        $this->ensureEnoughPairs($pool, $pairCount, $minGap);
        $deck = [];

        for ($remaining = $pairCount - 1; $remaining >= 0; $remaining--) {
            $deck[] = $this->drawPair($pool, $remaining, $minGap);
        }

        return $deck;
    }

    /**
     * @param  iterable<Candidate>  $candidates
     * @return Pool
     */
    private function groupByCategory(iterable $candidates): array
    {
        $pool = [];

        foreach ($candidates as $candidate) {
            $pool[$candidate['category_id']][$candidate['id']] = $candidate['year'];
        }

        return $pool;
    }

    /**
     * @param  Pool  $pool
     */
    private function ensureEnoughPairs(array $pool, int $pairCount, int $minGap): void
    {
        if ($this->countPairs($pool, $minGap) < $pairCount) {
            throw new InsufficientArtifactsException('Not enough valid artifact pairs.');
        }
    }

    /**
     * Takes a random pair out of the pool, but only one that leaves enough pairs for the remaining rounds.
     * Such a pair always exists, because the pool had enough pairs before.
     *
     * @param  Pool  $pool
     * @return array{int, int}
     */
    private function drawPair(array &$pool, int $remaining, int $minGap): array
    {
        foreach ($this->randomPairs($pool, $minGap) as $categoryId => $pair) {
            $rest = $pool;
            unset($rest[$categoryId][$pair[0]], $rest[$categoryId][$pair[1]]);

            if ($this->countPairs($rest, $minGap) >= $remaining) {
                $pool = $rest;
                shuffle($pair);

                return $pair;
            }
        }

        throw new InsufficientArtifactsException('Not enough valid artifact pairs.');
    }

    /**
     * Every valid pair, one category after the other, in random order.
     *
     * @param  Pool  $pool
     * @return Generator<int, array{int, int}> category ID => pair
     */
    private function randomPairs(array $pool, int $minGap): Generator
    {
        $categoryIds = array_keys($pool);
        shuffle($categoryIds);

        foreach ($categoryIds as $categoryId) {
            foreach ($this->pairsOfCategory($pool[$categoryId], $minGap) as $pair) {
                yield $categoryId => $pair;
            }
        }
    }

    /**
     * @param  array<int, int>  $years
     * @return Generator<int, array{int, int}>
     */
    private function pairsOfCategory(array $years, int $minGap): Generator
    {
        $ids = array_keys($years);
        shuffle($ids);

        while (($first = array_pop($ids)) !== null) {
            foreach ($ids as $second) {
                if (abs($years[$first] - $years[$second]) >= $minGap) {
                    yield [$first, $second];
                }
            }
        }
    }

    /**
     * The highest number of pairs the pool can give.
     *
     * @param  Pool  $pool
     */
    private function countPairs(array $pool, int $minGap): int
    {
        return array_sum(array_map(fn (array $years): int => $this->countCategoryPairs($years, $minGap), $pool));
    }

    /**
     * Matching the older half with the newer half, in order, gives the most pairs. Used only for counting:
     * a deck made this way would always show the same artifacts as the older ones.
     *
     * @param  array<int, int>  $years
     */
    private function countCategoryPairs(array $years, int $minGap): int
    {
        sort($years);
        $half = intdiv(count($years), 2);
        $pairs = 0;

        for ($newer = $half; $pairs < $half && $newer < count($years); $newer++) {
            if ($minGap <= $years[$newer] - $years[$pairs]) {
                $pairs++;
            }
        }

        return $pairs;
    }
}
