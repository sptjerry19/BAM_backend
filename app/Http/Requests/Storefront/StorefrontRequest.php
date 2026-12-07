<?php

namespace App\Http\Requests\Storefront;

use App\Http\Requests\Concerns\HasApiValidationMessages;
use Illuminate\Foundation\Http\FormRequest;

class StorefrontRequest extends FormRequest
{
    use HasApiValidationMessages;

    public function rules(): array
    {
        return [
            'revision' => ['required_without:request_id', 'prohibits:request_id', 'integer', 'min:0'],
            'request_id' => ['required_without:revision', 'uuid'],
            'cart' => [$this->has('favorites') ? 'sometimes' : 'present', 'array', 'max:100'],
            'cart.*' => ['array:productId,qty'],
            'cart.*.productId' => ['required', 'integer', 'min:1', 'distinct'],
            'cart.*.qty' => ['required', 'integer', 'min:1', 'max:99'],
            'favorites' => ['sometimes', 'array', 'max:200'],
            'favorites.*' => ['required', 'string', 'regex:/\A(product|court):[1-9]\d{0,17}\z/', 'distinct'],
        ];
    }
}
