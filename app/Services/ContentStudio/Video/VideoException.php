<?php

namespace App\Services\ContentStudio\Video;

use RuntimeException;
use Throwable;

/**
 * `retryable` separates infrastructure trouble (a timeout, the voice service being
 * down) from data that will fail the same way every time (a broken file).
 */
final class VideoException extends RuntimeException
{
    public function __construct(public readonly string $reasonCode, string $message, public readonly bool $retryable = false, ?Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }
}
