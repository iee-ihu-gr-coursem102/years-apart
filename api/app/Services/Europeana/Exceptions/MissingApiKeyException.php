<?php

declare(strict_types=1);

namespace App\Services\Europeana\Exceptions;

final class MissingApiKeyException extends EuropeanaException
{
    public function __construct()
    {
        parent::__construct('The Europeana API key is not configured. Set EUROPEANA_API_KEY in the .env file.');
    }
}
