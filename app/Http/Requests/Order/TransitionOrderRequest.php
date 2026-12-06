<?php

namespace App\Http\Requests\Order;

use App\Http\Requests\Concerns\HasApiValidationMessages;
use Illuminate\Foundation\Http\FormRequest;

class TransitionOrderRequest extends FormRequest
{
    use HasApiValidationMessages;

    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return ['status' => 'required|in:confirmed,packing,shipped,delivered,cancelled', 'reason' => 'required|string|max:1000', 'tracking_number' => 'nullable|string|max:120', 'cod_collected' => 'nullable|boolean'];
    }
}
