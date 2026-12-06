<?php

namespace App\Enums\ContentStudio;

enum PublicationStatus: string
{
    case Pending = 'pending';       // waiting for its time in our queue
    case Sending = 'sending';       // the request is being made
    case Processing = 'processing'; // the provider accepted it and is working
    case Published = 'published';   // the provider confirmed it
    case Unknown = 'unknown';       // we cannot tell whether it exists: a person decides, never resend
    case Failed = 'failed';
    case Blocked = 'blocked';       // credentials or permissions
    case Missed = 'missed';         // its time passed without being sent
    case Cancelled = 'cancelled';

    /** While one of these exists, the item may not get another publication. */
    public static function active(): array
    {
        return [self::Pending, self::Sending, self::Processing, self::Unknown, self::Published];
    }
}
