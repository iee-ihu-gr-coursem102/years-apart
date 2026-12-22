<?php

declare(strict_types=1);

use App\Services\Europeana\EuropeanaDateParser;

it('converts BCE dates to negative years', function (string $raw, int $expected) {
    expect((new EuropeanaDateParser)->parse($raw))->toBe($expected);
})->with([
    '"478 BCE"' => ['478 BCE', -478],
    '"478 BC"' => ['478 BC', -478],
    '"478 B.C."' => ['478 B.C.', -478],
    'signed "-478"' => ['-478', -478],
    'zero-padded "-0480"' => ['-0480', -480],
    'approximate "c. 480 BC"' => ['c. 480 BC', -480],
]);

it('converts CE and approximate dates to positive years', function (string $raw, int $expected) {
    expect((new EuropeanaDateParser)->parse($raw))->toBe($expected);
})->with([
    '"1504"' => ['1504', 1504],
    '"1504 CE"' => ['1504 CE', 1504],
    '"1504 AD"' => ['1504 AD', 1504],
    '"AD 1504"' => ['AD 1504', 1504],
    '"c. 1500"' => ['c. 1500', 1500],
    '"circa 1500"' => ['circa 1500', 1500],
    '"ca. 1500"' => ['ca. 1500', 1500],
    'ISO date "1504-05-01"' => ['1504-05-01', 1504],
    'two-digit "98"' => ['98', 98],
]);

it('collapses a range of at most 50 years to its midpoint', function (string $raw, int $expected) {
    expect((new EuropeanaDateParser)->parse($raw))->toBe($expected);
})->with([
    '"1500-1510"' => ['1500-1510', 1505],
    'en dash "1500 – 1520"' => ['1500 – 1520', 1510],
    'shared era "480-470 BC"' => ['480-470 BC', -475],
    'Europeana year pair "-339/-336"' => ['-339/-336', -338],
    'exactly 50 years "1450 to 1500"' => ['1450 to 1500', 1475],
]);

it('rejects missing, unparseable, zero and wide or ambiguous dates', function (?string $raw) {
    expect((new EuropeanaDateParser)->parse($raw))->toBeNull();
})->with([
    'null' => [null],
    'empty' => [''],
    'whitespace' => ['   '],
    'year zero' => ['0'],
    'year zero AD' => ['0 AD'],
    'free text' => ['unknown'],
    'period name' => ['Classical Greek'],
    'century' => ['5th century BC'],
    'multi-century range' => ['1500-1700'],
    'wide Europeana year pair' => ['-300/-700'],
    'range centred on year zero' => ['10 BC - 10 AD'],
    'negative year with AD' => ['-478 AD'],
]);
