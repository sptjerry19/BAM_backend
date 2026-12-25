<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Order extends Model
{
    /**
     * Each status and the ones an admin can change it to. A shipped order can still be cancelled: the customer did not
     * take it and the goods came back. A cancelled one can be taken up again if the goods are still there.
     */
    public const TRANSITIONS = [
        'pending' => ['confirmed', 'paid', 'cancelled'],
        'confirmed' => ['paid', 'shipped', 'cancelled'],
        'paid' => ['shipped', 'cancelled'],
        'shipped' => ['cancelled'],
        'cancelled' => ['confirmed'],
    ];

    protected $fillable = [
        'member_id',
        'customer_name',
        'customer_phone',
        'customer_email',
        'shipping_address',
        'note',
        'payment_method',
        'total',
        'status',
        'items',
        'holds_stock',
        'hold_until',
        'status_note',
        'status_changed_at',
        'status_changed_by',
    ];

    protected $casts = [
        'total' => 'integer',
        'items' => 'array',
        'holds_stock' => 'boolean',
        'hold_until' => 'datetime',
        'status_changed_at' => 'datetime',
        'status_changed_by' => 'integer',
    ];

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }
}
