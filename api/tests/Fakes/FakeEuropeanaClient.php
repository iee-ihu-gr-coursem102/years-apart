<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Contracts\EuropeanaClientInterface;
use App\DTOs\Europeana\SearchCriteria;
use App\Services\Europeana\Exceptions\EuropeanaException;

/**
 * Returns canned Europeana items (or throws), and records what it was asked for.
 */
final class FakeEuropeanaClient implements EuropeanaClientInterface
{
    public ?SearchCriteria $lastCriteria = null;

    /**
     * @param  list<array<string, mixed>>  $items
     */
    public function __construct(
        private readonly array $items = [],
        private readonly ?EuropeanaException $failure = null,
    ) {}

    public function search(SearchCriteria $criteria): array
    {
        $this->lastCriteria = $criteria;

        if ($this->failure !== null) {
            throw $this->failure;
        }

        return $this->items;
    }
}
