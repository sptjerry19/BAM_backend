<?php

namespace App\Models\ContentStudio;

use Illuminate\Database\Eloquent\Model;

class ContentChannelMetric extends Model
{
    protected $fillable = ['channel_id', 'date', 'followers', 'new_followers', 'profile_views', 'total_views'];

    protected $casts = ['date' => 'date', 'followers' => 'integer', 'new_followers' => 'integer'];
}
