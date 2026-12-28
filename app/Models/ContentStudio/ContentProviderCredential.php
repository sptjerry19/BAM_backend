<?php

namespace App\Models\ContentStudio;

use Illuminate\Database\Eloquent\Model;

class ContentProviderCredential extends Model
{
    protected $fillable = [
        'channel_id', 'provider', 'open_id', 'display_name', 'scopes', 'access_token', 'refresh_token',
        'access_expires_at', 'refresh_expires_at', 'connected_by', 'last_error',
    ];

    protected $casts = [
        'access_token' => 'encrypted',
        'refresh_token' => 'encrypted',
        'access_expires_at' => 'datetime',
        'refresh_expires_at' => 'datetime',
    ];

    // never serialised into an API response or a log by accident
    protected $hidden = ['access_token', 'refresh_token'];

    /** @return list<string> */
    public function scopeList(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $this->scopes))));
    }
}
