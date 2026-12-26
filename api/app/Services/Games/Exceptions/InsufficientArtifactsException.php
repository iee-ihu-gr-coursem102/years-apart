<?php

declare(strict_types=1);

namespace App\Services\Games\Exceptions;

use DomainException;

/**
 * The approved artifacts cannot give the requested number of valid pairs.
 */
final class InsufficientArtifactsException extends DomainException {}
