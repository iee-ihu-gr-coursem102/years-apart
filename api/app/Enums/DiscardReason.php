<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Why a Europeana record was not imported.
 */
enum DiscardReason: string
{
    case NonEnglish = 'non_english';
    case MissingImage = 'missing_image';
    case BrokenImage = 'broken_image';
    case InvalidDate = 'invalid_date';
}
