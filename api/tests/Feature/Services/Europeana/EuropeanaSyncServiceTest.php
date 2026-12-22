<?php

declare(strict_types=1);

use App\Contracts\EuropeanaClientInterface;
use App\DTOs\Europeana\SearchCriteria;
use App\Enums\ArtifactStatus;
use App\Models\Artifact;
use App\Models\Category;
use App\Services\Europeana\EuropeanaSyncService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Fakes\FakeEuropeanaClient;

const PAINTING_IDS = [
    '/1101/https___www_searchculture_gr_aggregator_edm_theocharakis_000163_103032',
    '/1101/https___www_searchculture_gr_aggregator_edm_theocharakis_000163_103033',
    '/1101/https___www_searchculture_gr_aggregator_edm_theocharakis_000163_103034',
];

function useEuropeanaItems(array $items): void
{
    app()->instance(EuropeanaClientInterface::class, new FakeEuropeanaClient($items));
}

it('imports valid records as pending under the chosen category and reports accurate counts', function () {
    $category = Category::factory()->create();
    useEuropeanaItems(europeanaItems('paintings_ce'));
    Http::fake([
        'https://exhibition.thfdigital.gr/extra_large/5640.jpg' => Http::response('', 200),
        'https://exhibition.thfdigital.gr/extra_large/5653.jpg' => fn (Request $request) => Http::response('', $request->method() === 'HEAD' ? 405 : 206),
        'https://exhibition.thfdigital.gr/extra_large/5666.jpg' => Http::response('', 404),
    ]);

    $summary = app(EuropeanaSyncService::class)->import(new SearchCriteria('portrait painting', 15), $category->id);

    expect($summary)
        ->imported->toBe(2)
        ->skippedDuplicates->toBe(0)
        ->discardedInvalidDate->toBe(1)
        ->discardedNonEnglish->toBe(1)
        ->discardedImage->toBe(1);
    expect(Artifact::query()->pluck('europeana_id')->all())->toEqualCanonicalizing([PAINTING_IDS[0], PAINTING_IDS[1]]);
    $this->assertDatabaseHas('artifacts', [
        'europeana_id' => PAINTING_IDS[0],
        'category_id' => $category->id,
        'status' => ArtifactStatus::Pending->value,
        'title' => 'Woman with embroidery',
        'title_original' => 'Γυναίκα με κέντημα',
        'year' => 1918,
        'date_raw' => '1918',
        'image_url' => 'https://exhibition.thfdigital.gr/extra_large/5640.jpg',
        'source_url' => 'https://www.europeana.eu/item'.PAINTING_IDS[0],
        'rights_url' => 'http://creativecommons.org/licenses/by-sa/4.0/',
        'data_provider' => 'B&M Theocharakis Foundation for the Fine Arts and Music',
    ]);
});

it('imports BCE records with negative years', function () {
    $category = Category::factory()->create();
    useEuropeanaItems(europeanaItems('ancient_bce'));
    Http::fake(['https://finds.org.uk/images/thumbnails/*' => Http::response('', 200)]);

    $summary = app(EuropeanaSyncService::class)->import(new SearchCriteria('alexander coin', 15), $category->id);

    expect($summary->imported)->toBe(2);
    expect(Artifact::query()->orderBy('year')->pluck('year')->all())->toBe([-339, -336]);
});

it('never duplicates or changes existing records when re-importing', function (ArtifactStatus $status) {
    $category = Category::factory()->create();
    $existing = Artifact::factory()->create([
        'europeana_id' => PAINTING_IDS[0],
        'title' => 'Curated title',
        'year' => 1917,
        'description' => 'Curated description',
        'status' => $status,
    ]);
    $before = $existing->fresh()->getAttributes();
    useEuropeanaItems(europeanaItems('paintings_ce'));
    Http::fake(['https://exhibition.thfdigital.gr/*' => Http::response('', 200)]);

    $summary = app(EuropeanaSyncService::class)->import(new SearchCriteria('portrait painting', 15), $category->id);

    expect($summary)->imported->toBe(2)->skippedDuplicates->toBe(1);
    expect(Artifact::query()->where('europeana_id', PAINTING_IDS[0])->count())->toBe(1);
    expect($existing->fresh()->getAttributes())->toBe($before);
    Http::assertNotSent(fn (Request $request) => $request->url() === 'https://exhibition.thfdigital.gr/extra_large/5640.jpg');
})->with([
    'pending' => [ArtifactStatus::Pending],
    'approved' => [ArtifactStatus::Approved],
    'rejected' => [ArtifactStatus::Rejected],
]);

it('imports nothing and checks no images when every record is already stored', function () {
    $category = Category::factory()->create();
    foreach (PAINTING_IDS as $europeanaId) {
        Artifact::factory()->approved()->create(['europeana_id' => $europeanaId]);
    }
    useEuropeanaItems(europeanaItems('paintings_ce'));
    Http::fake();

    $summary = app(EuropeanaSyncService::class)->import(new SearchCriteria('portrait painting', 15), $category->id);

    expect($summary)->imported->toBe(0)->skippedDuplicates->toBe(3);
    expect(Artifact::query()->count())->toBe(3);
    Http::assertNothingSent();
});

it('counts a record repeated within one batch as a duplicate', function () {
    $category = Category::factory()->create();
    $item = europeanaItems('ancient_bce')[0];
    useEuropeanaItems([$item, $item]);
    Http::fake(['https://finds.org.uk/images/thumbnails/*' => Http::response('', 200)]);

    $summary = app(EuropeanaSyncService::class)->import(new SearchCriteria('alexander coin', 15), $category->id);

    expect($summary)->imported->toBe(1)->skippedDuplicates->toBe(1);
    expect(Artifact::query()->count())->toBe(1);
});
