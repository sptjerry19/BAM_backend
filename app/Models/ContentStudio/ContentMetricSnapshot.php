<?php

namespace App\Models\ContentStudio;

use Illuminate\Database\Eloquent\Model;

class ContentMetricSnapshot extends Model
{
    protected $fillable = [
        'publication_id', 'captured_at', 'source', 'views', 'likes', 'comments', 'shares', 'profile_views', 'avg_watch_seconds', 'completion_rate',
    ];

    protected $casts = [
        'captured_at' => 'datetime',
        'views' => 'integer',
        'likes' => 'integer',
        'comments' => 'integer',
        'shares' => 'integer',
        'profile_views' => 'integer',
        'avg_watch_seconds' => 'float',
        'completion_rate' => 'float',
    ];
}
