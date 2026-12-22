<?php

declare(strict_types=1);

namespace App\Services\Europeana\Exceptions;

use RuntimeException;

/**
 * Base for every Europeana failure. Messages are English and safe to show to administrators.
 */
abstract class EuropeanaException extends RuntimeException {}
