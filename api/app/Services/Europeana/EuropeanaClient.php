<?php

declare(strict_types=1);

namespace App\Services\Europeana;

use App\Contracts\EuropeanaClientInterface;
use App\DTOs\Europeana\SearchCriteria;
use App\Services\Europeana\Exceptions\EuropeanaUnavailableException;
use App\Services\Europeana\Exceptions\MissingApiKeyException;
use Illuminate\Container\Attributes\Config;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Europeana Search API client: GET {base_url}/search.json, images with open reuse rights only.
 */
final class EuropeanaClient implements EuropeanaClientInterface
{
    public function __construct(
        #[Config('services.europeana.key')] private readonly ?string $apiKey,
        #[Config('services.europeana.base_url')] private readonly string $baseUrl,
        #[Config('services.europeana.timeout')] private readonly int $timeout,
        #[Config('services.europeana.max_rows')] private readonly int $maxRows,
    ) {}

    public function search(SearchCriteria $criteria): array
    {
        if ($this->apiKey === null || trim($this->apiKey) === '') {
            throw new MissingApiKeyException;
        }

        $response = $this->send($criteria);

        if ($response->json('success') === false) {
            throw EuropeanaUnavailableException::becauseOfUnsuccessfulResponse();
        }

        $items = $response->json('items');

        return is_array($items) ? array_values(array_filter($items, 'is_array')) : [];
    }

    private function send(SearchCriteria $criteria): Response
    {
        try {
            $response = Http::baseUrl($this->baseUrl)
                ->timeout($this->timeout)
                ->acceptJson()
                ->get('search.json', $this->queryParameters($criteria));
        } catch (ConnectionException) {
            throw EuropeanaUnavailableException::becauseOfConnection();
        }

        if ($response->failed()) {
            throw EuropeanaUnavailableException::becauseOfStatus($response->status());
        }

        return $response;
    }

    /**
     * @return array<string, string|int>
     */
    private function queryParameters(SearchCriteria $criteria): array
    {
        return [
            'wskey' => (string) $this->apiKey,
            'query' => $criteria->query,
            'rows' => max(1, min($criteria->rows, $this->maxRows)),
            'qf' => 'TYPE:IMAGE',
            'media' => 'true',
            'reusability' => 'open',
            'profile' => 'rich',
            'cursor' => '*',
        ];
    }
}
