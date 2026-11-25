<?php

namespace App\Services\ContentStudio\Rights;

use RuntimeException;

/** A rights change that is refused (missing or incomplete evidence). */
final class RightsException extends RuntimeException
{
    /** @param list<string> $problems */
    public function __construct(public readonly array $problems)
    {
        parent::__construct('Rights evidence is not sufficient: '.implode('; ', $problems));
    }
}
