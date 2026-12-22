<?php

declare(strict_types=1);

use App\DTOs\Europeana\SearchCriteria;
use App\Services\Europeana\EuropeanaClient;
use App\Services\Europeana\Exceptions\EuropeanaUnavailableException;
use App\Services\Europeana\Exceptions\MissingApiKeyException;
use Illuminate\Support\Facades\Http;

const EUROPEANA_SEARCH_URL = 'https://api.europeana.eu/record/v2/search.json*';

beforeEach(function () {
    config(['services.europeana.key' => 'test-europeana-key']);
});

it('searches Europeana with the required query parameters and returns the items', function () {
    Http::fake([EUROPEANA_SEARCH_URL => Http::response(europeanaFixture('ancient_bce'))]);

    $items = app(EuropeanaClient::class)->search(new SearchCriteria('alexander coin', 15));

    expect($items)->toHaveCount(3)
        ->and($items[0]['id'])->toBe('/2048087/ProvidedCHO_British_Museum_and_The_Portable_Antiquities_Scheme_SWYOR_6785D2');
    [$request] = Http::recorded()->first();
    expect($request->method())->toBe('GET')
        ->and(strtok($request->url(), '?'))->toBe('https://api.europeana.eu/record/v2/search.json')
        ->and($request->data())->toEqual([
            'wskey' => 'test-europeana-key',
            'query' => 'alexander coin',
            'rows' => '15',
            'qf' => 'TYPE:IMAGE',
            'media' => 'true',
            'reusability' => 'open',
            'profile' => 'rich',
            'cursor' => '*',
        ]);
});

it('caps the batch size at the configured maximum', function () {
    Http::fake([EUROPEANA_SEARCH_URL => Http::response(europeanaFixture('ancient_bce'))]);

    app(EuropeanaClient::class)->search(new SearchCriteria('coin', 500));

    Http::assertSent(fn ($request) => (int) $request->data()['rows'] === 100);
});

it('fails before calling Europeana when the API key is missing', function (?string $key) {
    config(['services.europeana.key' => $key]);
    Http::fake([EUROPEANA_SEARCH_URL => Http::response(europeanaFixture('ancient_bce'))]);

    expect(fn () => app(EuropeanaClient::class)->search(new SearchCriteria('coin', 15)))
        ->toThrow(MissingApiKeyException::class, 'EUROPEANA_API_KEY');
    Http::assertNothingSent();
})->with(['null' => [null], 'empty' => ['']]);

it('fails cleanly when Europeana returns an error status', function (int $status) {
    Http::fake([EUROPEANA_SEARCH_URL => Http::response(['success' => false, 'error' => 'Invalid query'], $status)]);

    expect(fn () => app(EuropeanaClient::class)->search(new SearchCriteria('coin', 15)))
        ->toThrow(EuropeanaUnavailableException::class, "Europeana returned an error (HTTP {$status}).");
})->with([401, 429, 500, 503]);

it('fails cleanly without exposing the API key when Europeana cannot be reached', function () {
    Http::fake([EUROPEANA_SEARCH_URL => Http::failedConnection('cURL error 28: timed out for https://api.europeana.eu/record/v2/search.json?wskey=test-europeana-key')]);

    try {
        app(EuropeanaClient::class)->search(new SearchCriteria('coin', 15));
        $this->fail('Expected an EuropeanaUnavailableException.');
    } catch (EuropeanaUnavailableException $exception) {
        expect($exception->getMessage())->toBe('Europeana could not be reached or did not respond in time. Please try again later.')
            ->and($exception->getPrevious())->toBeNull();
    }
});

it('fails cleanly when Europeana reports an unsuccessful search', function () {
    Http::fake([EUROPEANA_SEARCH_URL => Http::response(['success' => false, 'error' => 'Invalid query'])]);

    expect(fn () => app(EuropeanaClient::class)->search(new SearchCriteria('coin', 15)))
        ->toThrow(EuropeanaUnavailableException::class, 'not successful');
});
