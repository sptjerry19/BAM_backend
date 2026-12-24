<?php

namespace App\Http\Requests\Badminton;

use App\Http\Requests\Concerns\HasApiValidationMessages;
use Illuminate\Foundation\Http\FormRequest;

class ChannelReviewRequest extends FormRequest
{
    use HasApiValidationMessages;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => 'required|in:reviewed,dismissed',
            'hide' => 'sometimes|boolean',
        ];
    }
}
