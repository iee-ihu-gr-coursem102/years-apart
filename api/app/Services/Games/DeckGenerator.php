<?php

declare(strict_types=1);

namespace App\Services\Games;

use InvalidArgumentException;

/**
 * @phpstan-type Candidate array{id: int, category_id: int, year: int}
 * @phpstan-type Pair array{Candidate, Candidate}
 */
final class DeckGenerator
{
    /**
     * @param  iterable<Candidate>  $candidates
     * @return list<array{int, int}>
     */
    public function generate(iterable $candidates, int $pairCount, int $minGap): array
    {
        if ($pairCount < 1 || $minGap < 1) {
            throw new InvalidArgumentException('Invalid deck configuration.');
        }

        $pairs = $this->buildPool($candidates, $minGap);

        if (count($pairs) < $pairCount) {
            throw new InsufficientArtifactsException('Not enough valid artifact pairs.');
        }

        shuffle($pairs);

        return array_map($this->pairIds(...), array_slice($pairs, 0, $pairCount));
    }

    /**
     * @param  iterable<Candidate>  $candidates
     * @return array<int, list<Candidate>>
     */
    private function groupByCategory(iterable $candidates): array
    {
        $groups = [];
        $seen = [];

        foreach ($candidates as $candidate) {
            if (isset($seen[$candidate['id']])) {
                continue;
            }

            $seen[$candidate['id']] = true;
            $groups[$candidate['category_id']][] = $candidate;
        }

        return $groups;
    }

    /**
     * @param  iterable<Candidate>  $candidates
     * @return list<Pair>
     */
    private function buildPool(iterable $candidates, int $minGap): array
    {
        $pairs = [];

        foreach ($this->groupByCategory($candidates) as $items) {
            array_push($pairs, ...$this->matchCategory($items, $minGap));
        }

        return $pairs;
    }

    /**
     * @param  list<Candidate>  $items
     * @return list<Candidate>
     */
    private function sortCandidates(array $items): array
    {
        shuffle($items);

        usort($items, fn (array $a, array $b): int => $a['year'] <=> $b['year']);

        return $items;
    }

    /**
     * @param  list<Candidate>  $items
     * @return list<Pair>
     */
    private function matchCategory(array $items, int $minGap): array
    {
        $items = $this->sortCandidates($items);
        $middle = intdiv(count($items), 2);
        $left = 0;
        $pairs = [];

        for ($right = $middle; $left < $middle && $right < count($items); $right++) {
            if ($this->canPair($items[$left], $items[$right], $minGap)) {
                $pairs[] = [$items[$left++], $items[$right]];
            }
        }

        return $this->randomizeMatches($pairs, $minGap);
    }

    /**
     * @param  Candidate  $a
     * @param  Candidate  $b
     */
    private function canPair(array $a, array $b, int $minGap): bool
    {
        return $a['id'] !== $b['id']
            && $a['category_id'] === $b['category_id']
            && abs($a['year'] - $b['year']) >= $minGap;
    }

    /**
     * @param  list<Pair>  $pairs
     * @return list<Pair>
     */
    private function randomizeMatches(array $pairs, int $minGap): array
    {
        for ($i = 0; $i < count($pairs); $i++) {
            $j = random_int(0, count($pairs) - 1);

            if ($this->canPair($pairs[$i][0], $pairs[$j][1], $minGap)
                && $this->canPair($pairs[$j][0], $pairs[$i][1], $minGap)) {
                [$pairs[$i][1], $pairs[$j][1]] = [$pairs[$j][1], $pairs[$i][1]];
            }
        }

        return $pairs;
    }

    /**
     * @param  Pair  $pair
     * @return array{int, int}
     */
    private function pairIds(array $pair): array
    {
        shuffle($pair);

        return [$pair[0]['id'], $pair[1]['id']];
    }
}
