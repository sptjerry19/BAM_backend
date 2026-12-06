<?php

namespace App\Http\Requests\Order;

use App\Http\Requests\Concerns\HasApiValidationMessages;
use Illuminate\Foundation\Http\FormRequest;

class IndexOrderRequest extends FormRequest
{
    use HasApiValidationMessages;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['per_page' => 'nullable|integer|min:1|max:100', 'page' => 'nullable|integer|min:1', 'fulfillment_status' => 'nullable|in:pending,confirmed,packing,shipped,delivered,cancelled,expired,legacy', 'payment_status' => 'nullable|in:cod_due,paid,void,unverified,awaiting_payment,refunded', 'filter' => 'nullable|in:review,pending,refund', 'search' => 'nullable|string|max:120', 'from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d'.($this->filled('from') ? '|after_or_equal:from' : '')];
    }
}
