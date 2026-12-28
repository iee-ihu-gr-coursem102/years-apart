<?php

declare(strict_types=1);

use App\DTOs\Europeana\ArtifactCandidate;
use App\Enums\DiscardReason;
use App\Services\Europeana\EuropeanaDateParser;
use App\Services\Europeana\EuropeanaRecordMapper;

function mapEuropeanaItem(array $item): ArtifactCandidate|DiscardReason
{
    return (new EuropeanaRecordMapper(new EuropeanaDateParser))->map($item);
}

it('maps an English BCE record and preserves its attribution', function () {
    $candidate = mapEuropeanaItem(europeanaItems('ancient_bce')[0]);

    expect($candidate)->toBeInstanceOf(ArtifactCandidate::class)
        ->europeanaId->toBe('/2048087/ProvidedCHO_British_Museum_and_The_Portable_Antiquities_Scheme_SWYOR_6785D2')
        ->title->toBe('GREEK AND ROMAN PROVINCIAL COIN')
        ->description->toStartWith('Copper alloy coin of Alexander the Great')
        ->year->toBe(-339)
        ->dateRaw->toBe('-339')
        ->imageUrl->toBe('https://finds.org.uk/images/thumbnails/283598.jpg')
        ->sourceUrl->toBe('https://www.europeana.eu/item/2048087/ProvidedCHO_British_Museum_and_The_Portable_Antiquities_Scheme_SWYOR_6785D2')
        ->rightsUrl->toBe('http://creativecommons.org/licenses/by/3.0/')
        ->dataProvider->toBe('The Portable Antiquities Scheme')
        ->titleOriginal->toBeNull()
        ->material->toBeNull();
});

it('keeps the provider\'s non-English wording in the original fields', function () {
    $candidate = mapEuropeanaItem(europeanaItems('paintings_ce')[0]);

    expect($candidate)->toBeInstanceOf(ArtifactCandidate::class)
        ->title->toBe('Woman with embroidery')
        ->titleOriginal->toBe('Γυναίκα με κέντημα')
        ->descriptionOriginal->toStartWith('"Σπ.Παπαλουκάς-Συλλογή Ιδρύματος Β.&Μ.θεοχαράκη", σελ.40')
        ->year->toBe(1918)
        ->dateRaw->toBe('1918');
});

it('strips the tracking query, which carries the API key, from the source URL', function () {
    $item = europeanaItems('ancient_bce')[0];
    $item['guid'] = 'https://www.europeana.eu/item/2048087/X?utm_source=api&utm_campaign=secret-key';

    expect(mapEuropeanaItem($item)->sourceUrl)->toBe('https://www.europeana.eu/item/2048087/X');
});

it('discards records without both an English title and an English description', function (string $fixture, int $index) {
    expect(mapEuropeanaItem(europeanaItems($fixture)[$index]))->toBe(DiscardReason::NonEnglish);
})->with([
    'English title only' => ['paintings_ce', 4],
    'Dutch only' => ['mixed_language', 1],
    'no title at all' => ['mixed_language', 2],
]);

it('discards records whose English description has fewer than five words', function (string $description, bool $isImported) {
    $item = europeanaItems('ancient_bce')[0];
    $item['dcDescriptionLangAware'] = ['en' => [$description]];

    expect(mapEuropeanaItem($item) instanceof ArtifactCandidate)->toBe($isImported);
})->with([
    'one word' => ['flower', false],
    'four words' => ['A small bronze coin', false],
    'four words and numbers' => ['Bronze coin, plate 12, 1905, no. 40', false],
    'five words' => ['A small bronze Greek coin', true],
]);

it('discards records without a usable image URL', function (mixed $imageUrls) {
    $item = europeanaItems('ancient_bce')[0];
    $item['edmIsShownBy'] = $imageUrls;

    expect(mapEuropeanaItem($item))->toBe(DiscardReason::MissingImage);
})->with([
    'missing' => [null],
    'empty list' => [[]],
    'not http' => [['ftp://finds.org.uk/images/283598.jpg']],
    'longer than the column' => [['https://finds.org.uk/'.str_repeat('a', 1000).'.jpg']],
]);

it('discards records without a parseable year', function (string $fixture, int $index) {
    expect(mapEuropeanaItem(europeanaItems($fixture)[$index]))->toBe(DiscardReason::InvalidDate);
})->with([
    'no year' => ['ancient_bce', 2],
    'no year, Greek collection' => ['paintings_ce', 3],
]);

it('discards an English record whose years span a wide range', function () {
    $item = europeanaItems('mixed_language')[0];
    $item['year'] = ['-300', '-700'];

    expect(mapEuropeanaItem($item))->toBe(DiscardReason::InvalidDate);
});
