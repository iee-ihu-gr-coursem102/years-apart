<?php

declare(strict_types=1);

namespace App\Contracts;

use App\DTOs\Europeana\SearchCriteria;
use App\Services\Europeana\Exceptions\EuropeanaException;

/**
 * Searches the Europeana Search API. Bound in the container so tests can swap in a fake.
 */
interface EuropeanaClientInterface
{
    /**
     * The raw `items` of one search page.
     *
     * @return list<array<string, mixed>>
     *
     * @throws EuropeanaException
     */
    public function search(SearchCriteria $criteria): array;
}
