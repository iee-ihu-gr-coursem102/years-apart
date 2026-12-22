<?php

declare(strict_types=1);

namespace App\DTOs\Europeana;

/**
 * What to ask the Europeana Search API for. The client caps `rows` at the configured batch maximum.
 */
final readonly class SearchCriteria
{
    public function __construct(
        public string $query,
        public int $rows,
    ) {}
}
