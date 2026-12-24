<?php

namespace App\Models\ContentStudio;

use App\Enums\ContentStudio\PublicationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ContentPublication extends Model
{
    protected $fillable = [
        'content_item_id', 'channel_id', 'provider', 'status', 'idempotency_key', 'scheduled_at', 'sent_at', 'published_at',
        'publish_id', 'provider_post_id', 'public_url', 'options_json', 'consent_by', 'consent_at', 'attempts', 'error_code', 'error_message',
    ];

    protected $casts = [
        'status' => PublicationStatus::class,
        'options_json' => 'array',
        'scheduled_at' => 'datetime',
        'sent_at' => 'datetime',
        'published_at' => 'datetime',
        'consent_at' => 'datetime',
        'attempts' => 'integer',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(ContentItem::class, 'content_item_id');
    }

    public function snapshots(): HasMany
    {
        return $this->hasMany(ContentMetricSnapshot::class, 'publication_id');
    }
}
