<?php

namespace App\Http\Requests\Order;

use App\Http\Requests\Concerns\HasApiValidationMessages;
use Illuminate\Foundation\Http\FormRequest;

class QuoteOrderRequest extends FormRequest
{
    use HasApiValidationMessages;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'items' => 'required|array|min:1|max:30', 'items.*.product_id' => 'required|integer|distinct|exists:products,id',
            'items.*.qty' => 'required|integer|min:1|max:99', 'items.*.price' => 'prohibited',
            'voucher_code' => 'nullable|string|max:40', 'points_to_use' => 'nullable|integer|min:0|max:100000000',
            'member_id' => 'prohibited', 'status' => 'prohibited', 'payment_status' => 'prohibited', 'total' => 'prohibited',
        ];
    }
}
