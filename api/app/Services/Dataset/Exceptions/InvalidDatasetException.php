<?php

declare(strict_types=1);

namespace App\Services\Dataset\Exceptions;

use RuntimeException;

/**
 * The sample dataset is missing, malformed or empty. The message is safe to show to the developer.
 */
final class InvalidDatasetException extends RuntimeException
{
    public static function becauseFileIsMissing(string $path): self
    {
        return new self("Dataset file not found: {$path}. Create it with dev:export.");
    }

    public static function becauseContentIsInvalid(string $reason): self
    {
        return new self("The dataset file is invalid: {$reason}");
    }

    public static function becauseNothingIsApproved(): self
    {
        return new self('There are no approved artifacts to export. Approve some in /admin first.');
    }
}
