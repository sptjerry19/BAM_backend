<?php

namespace App\Http\Requests\Order;

use App\Http\Requests\Concerns\HasApiValidationMessages;
use Illuminate\Foundation\Http\FormRequest;

class PromotionRequest extends FormRequest
{
    use HasApiValidationMessages;

    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('code'))) {
            $this->merge(['code' => strtoupper(trim($this->input('code')))]);
        }
    }

    public function rules(): array
    {
        return ['code' => 'required|string|max:40|regex:/^[A-Z0-9_-]+$/', 'type' => 'required|in:fixed,percent,shipping', 'value' => 'required|integer|min:0|max:1000000000', 'min_subtotal' => 'required|integer|min:0|max:1000000000', 'max_discount' => 'nullable|integer|min:0|max:1000000000', 'max_uses' => 'nullable|integer|min:1|max:1000000', 'per_user_limit' => 'nullable|integer|min:1|max:1000000', 'allow_points' => 'required|boolean', 'active' => 'required|boolean', 'starts_at' => 'required|date', 'ends_at' => 'required|date|after:starts_at'];
    }
}
