<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BookingGroup extends Model
{
    public $incrementing = false;
    protected $keyType = 'string';
    protected $guarded = [];
    protected $hidden = ['request_key', 'fingerprint'];
    protected $attributes = ['revision' => 1];
    protected $casts = ['hold_expires_at' => 'datetime', 'revision' => 'integer', 'total_price' => 'integer'];

    public function bookings()
    {
        return $this->hasMany(Booking::class, 'group_id');
    }

    public function court()
    {
        return $this->belongsTo(Court::class);
    }
}
