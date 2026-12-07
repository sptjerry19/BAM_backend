<?php

namespace App\Http\Requests\Stats;

use App\Http\Requests\Concerns\HasApiValidationMessages;
use Illuminate\Foundation\Http\FormRequest;

class StatsRequest extends FormRequest
{
    use HasApiValidationMessages;

    public function rules(): array
    {
        return [
            'from' => ['required_with:to', 'date_format:Y-m-d', 'before_or_equal:to'],
            'to' => ['required_with:from', 'date_format:Y-m-d'],
        ];
    }
}
