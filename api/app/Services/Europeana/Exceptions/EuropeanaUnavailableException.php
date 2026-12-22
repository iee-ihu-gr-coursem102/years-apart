<?php

declare(strict_types=1);

namespace App\Services\Europeana\Exceptions;

/**
 * Europeana could not be reached or answered with an error.
 * The underlying HTTP exception is deliberately not chained: its message can contain the request URL, and with it the API key.
 */
final class EuropeanaUnavailableException extends EuropeanaException
{
    public static function becauseOfStatus(int $status): self
    {
        return new self("Europeana returned an error (HTTP {$status}). Please try again later.");
    }

    public static function becauseOfConnection(): self
    {
        return new self('Europeana could not be reached or did not respond in time. Please try again later.');
    }

    public static function becauseOfUnsuccessfulResponse(): self
    {
        return new self('Europeana reported that the search was not successful. Please check the query and try again.');
    }
}
