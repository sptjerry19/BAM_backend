<?php

namespace App\Http\Requests\Order;

class PaymentActionRequest extends ReadOrderRequest
{
    public function authorize(): bool
    {
        return ! $this->routeIs('payments.bank', 'payments.complete') || ($this->user()?->isAdmin() ?? false);
    }

    public function rules(): array
    {
        if ($this->routeIs('payments.start')) {
            return parent::rules();
        }

        $rules = parent::rules() + ['reason' => 'required|string|max:1000'];
        if ($this->routeIs('payments.bank', 'payments.complete')) {
            $rules['receipt'] = 'required|string|max:160';
        }
        if ($this->routeIs('payments.bank')) {
            $rules['amount'] = 'required|integer|min:1|max:3000000000000';
        }
        if ($this->routeIs('payments.complete')) {
            $rules['returned'] = 'nullable|boolean';
        }

        return $rules;
    }
}
