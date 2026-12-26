<?php

declare(strict_types=1);

use App\Services\Games\DeckGenerator;
use App\Services\Games\Exceptions\InsufficientArtifactsException;

function makeDeckCandidates(array $years, int $categoryId = 1, int $firstId = 1): array
{
    return array_map(fn (int $year, int $index): array => [
        'id' => $firstId + $index,
        'category_id' => $categoryId,
        'year' => $year,
    ], $years, array_keys($years));
}

function expectValidDeck(array $deck, array $candidates, int $rounds, int $minGap): void
{
    $artifacts = array_column($candidates, null, 'id');
    $ids = array_merge(...$deck);

    expect($deck)->toHaveCount($rounds);
    expect(array_unique($ids))->toHaveCount($rounds * 2);

    foreach ($deck as $pair) {
        expect($pair)->toHaveCount(2);
        $a = $artifacts[$pair[0]];
        $b = $artifacts[$pair[1]];
        expect($a['category_id'])->toBe($b['category_id']);
        expect(abs($a['year'] - $b['year']))->toBeGreaterThanOrEqual($minGap);
    }
}

it('generates ten valid pairs from a single category', function () {
    $candidates = makeDeckCandidates(range(1000, 1380, 20));

    $deck = (new DeckGenerator)->generate($candidates, 10, 20);

    expectValidDeck($deck, $candidates, 10, 20);
});

it('generates ten valid pairs across multiple categories', function () {
    $candidates = [
        ...makeDeckCandidates(range(1000, 1180, 20), 1, 1),
        ...makeDeckCandidates(range(1500, 1680, 20), 2, 11),
    ];

    $deck = (new DeckGenerator)->generate($candidates, 10, 20);

    expectValidDeck($deck, $candidates, 10, 20);
});

it('handles BCE and CE years correctly', function (int $yearA, int $yearB, int $gap) {
    $candidates = makeDeckCandidates([$yearA, $yearB]);

    $deck = (new DeckGenerator)->generate($candidates, 1, $gap);

    expectValidDeck($deck, $candidates, 1, $gap);
})->with([
    'BCE years' => [-478, -400, 78],
    'BCE to CE' => [-100, 100, 200],
    'CE years' => [1500, 1520, 20],
]);

it('finds a complete matching instead of reaching a greedy dead end', function () {
    $candidates = makeDeckCandidates([1000, 1020, 1040, 1060]);

    $deck = (new DeckGenerator)->generate($candidates, 2, 40);

    expectValidDeck($deck, $candidates, 2, 40);
});

it('rejects a pool containing fewer than twenty artifacts', function () {
    $candidates = makeDeckCandidates(range(1000, 1360, 20));

    expect(fn () => (new DeckGenerator)->generate($candidates, 10, 20))
        ->toThrow(InsufficientArtifactsException::class);
});

it('rejects artifacts fragmented across twenty different categories', function () {
    $candidates = array_map(fn (int $id): array => [
        'id' => $id,
        'category_id' => $id,
        'year' => 1000 + $id * 20,
    ], range(1, 20));

    expect(fn () => (new DeckGenerator)->generate($candidates, 10, 20))
        ->toThrow(InsufficientArtifactsException::class);
});

it('rejects artifacts without sufficient year separation', function (array $years) {
    $candidates = makeDeckCandidates($years);

    expect(fn () => (new DeckGenerator)->generate($candidates, 10, 20))
        ->toThrow(InsufficientArtifactsException::class);
})->with([
    'identical years' => [array_fill(0, 20, 1500)],
    'years too close' => [range(1500, 1519)],
]);

it('does not count duplicate artifacts as available capacity', function () {
    $candidates = makeDeckCandidates(range(1000, 1360, 20));
    $candidates[] = $candidates[0];

    expect(fn () => (new DeckGenerator)->generate($candidates, 10, 20))
        ->toThrow(InsufficientArtifactsException::class);
});

it('rejects invalid game configuration', function (int $rounds, int $gap) {
    expect(fn () => (new DeckGenerator)->generate([], $rounds, $gap))
        ->toThrow(InvalidArgumentException::class, 'Invalid deck configuration.');
})->with([
    'zero rounds' => [0, 20],
    'negative rounds' => [-1, 20],
    'zero gap' => [10, 0],
    'negative gap' => [10, -1],
]);

/**
 * @return list<list<array{int, int}>>
 */
function generateDecks(array $candidates, int $times = 500): array
{
    return array_map(fn (): array => (new DeckGenerator)->generate($candidates, 10, 20), range(1, $times));
}

it('lets the same artifact be the older one in some games and the newer one in others', function () {
    $candidates = makeDeckCandidates(range(1000, 1580, 20));
    $years = array_column($candidates, 'year', 'id');
    $artifact = 11;

    $pairs = array_filter(array_merge(...generateDecks($candidates)), fn (array $pair): bool => in_array($artifact, $pair, true));
    $wins = array_filter($pairs, fn (array $pair): bool => $years[$artifact] === min($years[$pair[0]], $years[$pair[1]]));

    expect(count($wins))->toBeGreaterThan(0)->toBeLessThan(count($pairs));
});

it('can show every artifact when a category has an odd number of them', function () {
    $candidates = makeDeckCandidates(range(1000, 1400, 20));

    $shown = array_unique(array_merge(...array_merge(...generateDecks($candidates))));

    expect($shown)->toHaveCount(21);
});

it('does not let a big category push out a small one', function () {
    $candidates = [
        ...makeDeckCandidates(range(1000, 1995, 5), 1, 1),
        ...makeDeckCandidates(range(1000, 1380, 20), 2, 1001),
    ];

    $pairs = array_merge(...generateDecks($candidates));
    $small = array_filter($pairs, fn (array $pair): bool => $pair[0] > 1000);

    expect(count($small) / count($pairs))->toBeGreaterThan(0.3);
});

it('always completes the deck when the pool has exactly enough artifacts', function () {
    $candidates = makeDeckCandidates(range(1500, 1595, 5));

    foreach (generateDecks($candidates) as $deck) {
        expectValidDeck($deck, $candidates, 10, 20);
    }
});
