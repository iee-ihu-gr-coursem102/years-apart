<?php

declare(strict_types=1);

use App\Services\Europeana\ImageAvailabilityChecker;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

const IMAGE_URL = 'https://images.museum.example/vase.jpg';

it('accepts an image whose HEAD request succeeds', function () {
    Http::fake([IMAGE_URL => Http::response('', 200)]);

    $available = app(ImageAvailabilityChecker::class)->availableUrls([IMAGE_URL]);

    expect($available)->toBe([IMAGE_URL]);
    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request) => $request->method() === 'HEAD' && $request->url() === IMAGE_URL);
});

it('falls back to a one-byte ranged GET when HEAD is refused', function (int $headStatus, int $rangeStatus) {
    Http::fake([IMAGE_URL => fn (Request $request) => Http::response('', $request->method() === 'HEAD' ? $headStatus : $rangeStatus)]);

    $available = app(ImageAvailabilityChecker::class)->availableUrls([IMAGE_URL]);

    expect($available)->toBe([IMAGE_URL]);
    Http::assertSent(fn (Request $request) => $request->method() === 'GET' && $request->hasHeader('Range', 'bytes=0-0'));
})->with([
    'HEAD 403, GET 206' => [403, 206],
    'HEAD 403, GET 200' => [403, 200],
    'HEAD 405, GET 206' => [405, 206],
    'HEAD 405, GET 200' => [405, 200],
]);

it('rejects an image when the ranged GET fallback also fails', function (int $rangeStatus) {
    Http::fake([IMAGE_URL => fn (Request $request) => Http::response('', $request->method() === 'HEAD' ? 405 : $rangeStatus)]);

    expect(app(ImageAvailabilityChecker::class)->availableUrls([IMAGE_URL]))->toBe([]);
})->with([403, 404, 500]);

it('rejects missing and failing images without a fallback', function (int $status) {
    Http::fake([IMAGE_URL => Http::response('', $status)]);

    expect(app(ImageAvailabilityChecker::class)->availableUrls([IMAGE_URL]))->toBe([]);
    Http::assertSentCount(1);
})->with([404, 410, 500, 503]);

it('rejects an image whose server times out or refuses the connection', function () {
    Http::fake([IMAGE_URL => Http::failedConnection()]);

    expect(app(ImageAvailabilityChecker::class)->availableUrls([IMAGE_URL]))->toBe([]);
});

it('checks a batch of URLs together and keeps only the available ones', function () {
    Http::fake([
        'https://images.museum.example/ok.jpg' => Http::response('', 200),
        'https://images.museum.example/refuses-head.jpg' => fn (Request $request) => Http::response('', $request->method() === 'HEAD' ? 403 : 206),
        'https://images.museum.example/gone.jpg' => Http::response('', 404),
        'https://images.museum.example/down.jpg' => Http::failedConnection(),
    ]);

    $available = app(ImageAvailabilityChecker::class)->availableUrls([
        'https://images.museum.example/ok.jpg',
        'https://images.museum.example/refuses-head.jpg',
        'https://images.museum.example/gone.jpg',
        'https://images.museum.example/down.jpg',
    ]);

    expect($available)->toEqualCanonicalizing([
        'https://images.museum.example/ok.jpg',
        'https://images.museum.example/refuses-head.jpg',
    ]);
});

it('sends no requests for an empty list', function () {
    Http::fake();

    expect(app(ImageAvailabilityChecker::class)->availableUrls([]))->toBe([]);
    Http::assertNothingSent();
});
