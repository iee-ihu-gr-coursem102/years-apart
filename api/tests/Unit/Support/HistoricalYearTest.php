<?php

declare(strict_types=1);

use App\Support\HistoricalYear;

it('formats signed years as BCE or CE', function (int $year, string $expected) {
    expect(HistoricalYear::format($year))->toBe($expected);
})->with([
    [-478, '478 BCE'],
    [-1, '1 BCE'],
    [1, '1 CE'],
    [1504, '1504 CE'],
]);
