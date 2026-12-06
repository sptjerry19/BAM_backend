<?php

namespace App\Http\Requests\Order;

use App\Http\Requests\Concerns\HasApiValidationMessages;
use App\Services\Payment\PaymentService;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends QuoteOrderRequest
{
    use HasApiValidationMessages;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'member_id' => 'prohibited',
            'customer_name' => 'required|string|max:120',
            'customer_phone' => 'required|string|max:32',
            'customer_email' => 'required|email|max:255',
            'shipping_address' => 'required|string|max:500',
            'note' => 'nullable|string|max:1000',
            'payment_method' => ['required', Rule::in(app(PaymentService::class)->methods())],
            'idempotency_key' => 'required|uuid',
            'quote_hash' => 'required|string|size:64',
            'quote_expires_at' => 'required|integer',
        ]);
    }

    protected function customAttributes(): array
    {
        return [
            'customer_name' => __('messages.attributes.customer_name'),
            'customer_phone' => __('messages.attributes.customer_phone'),
            'customer_email' => __('messages.attributes.customer_email'),
            'shipping_address' => __('messages.attributes.shipping_address'),
            'payment_method' => __('messages.attributes.payment_method'),
        ];
    }
}
