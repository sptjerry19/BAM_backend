<?php

namespace App\Services\ContentStudio\Publishing;

use RuntimeException;

/** A publishing request a person made that is refused. `reasonCode` is stable. */
final class PublishException extends RuntimeException
{
    /** @param list<array<string, mixed>> $findings */
    public function __construct(public readonly string $reasonCode, string $message, public readonly array $findings = [], public readonly int $status = 422)
    {
        parent::__construct($message);
    }
}
