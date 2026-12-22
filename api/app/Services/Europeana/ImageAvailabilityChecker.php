<?php

declare(strict_types=1);

namespace App\Services\Europeana;

use Closure;
use Illuminate\Container\Attributes\Config;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Checks image URLs concurrently: HEAD first, then a one-byte ranged GET for servers that refuse HEAD (403/405).
 */
final class ImageAvailabilityChecker
{
    private const array HEAD_REFUSED_STATUSES = [403, 405];

    private const array RANGE_ACCEPTED_STATUSES = [200, 206];

    private const string USER_AGENT = 'YearsApart/1.0 (educational cultural heritage game)';

    public function __construct(
        #[Config('services.europeana.image_timeout')] private readonly int $timeout,
    ) {}

    /**
     * The subset of the given URLs that currently serve an image.
     *
     * @param  list<string>  $urls
     * @return list<string>
     */
    public function availableUrls(array $urls): array
    {
        $urls = array_values(array_unique($urls));
        $headResults = $this->pool($urls, fn (PendingRequest $request, string $url) => $request->head($url));

        $acceptedByHead = $this->urlsWhere($urls, $headResults, fn (Response $response): bool => $response->successful());
        $retryUrls = $this->urlsWhere($urls, $headResults, fn (Response $response): bool => in_array($response->status(), self::HEAD_REFUSED_STATUSES, true));

        $rangeResults = $this->pool($retryUrls, fn (PendingRequest $request, string $url) => $request->withHeaders(['Range' => 'bytes=0-0'])->get($url));
        $acceptedByRange = $this->urlsWhere($retryUrls, $rangeResults, fn (Response $response): bool => in_array($response->status(), self::RANGE_ACCEPTED_STATUSES, true));

        return [...$acceptedByHead, ...$acceptedByRange];
    }

    /**
     * Send one request per URL concurrently. A failed connection or timeout yields an exception instead of a Response.
     *
     * @param  list<string>  $urls
     * @param  Closure(PendingRequest, string): mixed  $send
     * @return array<int, mixed>
     */
    private function pool(array $urls, Closure $send): array
    {
        if ($urls === []) {
            return [];
        }

        return Http::pool(fn (Pool $pool): array => array_map(
            fn (int $index, string $url) => $send($this->configure($pool->as((string) $index)), $url),
            array_keys($urls),
            $urls,
        ));
    }

    private function configure(PendingRequest $request): PendingRequest
    {
        return $request
            ->timeout($this->timeout)
            ->connectTimeout($this->timeout)
            ->withUserAgent(self::USER_AGENT)
            ->withOptions(['allow_redirects' => true]);
    }

    /**
     * @param  list<string>  $urls
     * @param  array<int, mixed>  $results
     * @param  Closure(Response): bool  $accepts
     * @return list<string>
     */
    private function urlsWhere(array $urls, array $results, Closure $accepts): array
    {
        return array_values(array_filter(
            $urls,
            fn (string $url, int $index): bool => ($results[$index] ?? null) instanceof Response && $accepts($results[$index]),
            ARRAY_FILTER_USE_BOTH,
        ));
    }
}
