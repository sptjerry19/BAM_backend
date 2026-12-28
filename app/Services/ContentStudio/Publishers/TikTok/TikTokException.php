<?php

namespace App\Services\ContentStudio\Publishers\TikTok;

use RuntimeException;

/**
 * What a failed call means for us. The important one is UNKNOWN: a request that may
 * have been accepted must never be sent again without checking.
 */
final class TikTokException extends RuntimeException
{
    public const RATE_LIMITED = 'rate_limited'; // refused, try later

    public const CREDENTIALS = 'credentials';   // token invalid, expired or missing a scope

    public const PERMISSIONS = 'permissions';   // audit, URL verification, privacy, creator limits

    public const INVALID = 'invalid';           // our request or media is wrong

    public const TRANSIENT = 'transient';       // temporary, and nothing can have been created

    public const UNKNOWN = 'unknown';           // may or may not have been carried out

    public function __construct(public readonly string $kind, public readonly string $errorCode, string $message)
    {
        parent::__construct($message);
    }
}
