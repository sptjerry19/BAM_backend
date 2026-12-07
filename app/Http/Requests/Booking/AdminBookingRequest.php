<?php

namespace App\Http\Requests\Booking;

class AdminBookingRequest extends StoreBookingRequest
{
    public function rules(): array
    {
        return array_replace(parent::rules(), [
            'member_id'=>'required|integer|exists:members,id',
            'reason'=>'required|string|max:1000',
        ]);
    }
}
