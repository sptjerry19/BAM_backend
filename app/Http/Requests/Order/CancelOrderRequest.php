<?php

namespace App\Http\Requests\Order;

class CancelOrderRequest extends ReadOrderRequest
{
    public function rules(): array
    {
        return parent::rules() + ['reason' => 'required|string|max:1000'];
    }
}
