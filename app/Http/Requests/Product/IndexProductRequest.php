<?php

namespace App\Http\Requests\Product;

use App\Http\Requests\Concerns\HasApiValidationMessages;
use Illuminate\Foundation\Http\FormRequest;

class IndexProductRequest extends FormRequest
{
    use HasApiValidationMessages;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'search' => 'nullable|string|max:255',
            'category' => 'nullable|string|in:racket,shoes,shirt,shorts,shuttlecock,bag,grip,string,other',
            'min_price' => 'nullable|integer|min:0|max:2147483647',
            'max_price' => ['nullable', 'integer', 'min:0', 'max:2147483647', ...($this->filled('min_price') ? ['gte:min_price'] : [])],
            'hot' => 'nullable|boolean',
            'on_sale' => 'nullable|boolean',
            'sort' => 'nullable|string|in:price_asc,price_desc,hot,bestselling',
            'page' => 'nullable|integer|min:1',
            'per_page' => 'nullable|integer|min:1|max:100',
        ];
    }
}
