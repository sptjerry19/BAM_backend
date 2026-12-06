<?php

namespace App\Http\Requests\ContentStudio;

use App\Enums\ContentStudio\ContentSlot;
use App\Http\Requests\Concerns\HasApiValidationMessages;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DraftSettingsRequest extends FormRequest
{
    use HasApiValidationMessages;

    public function rules(): array
    {
        return [
            'defaults' => ['required', 'array:language,slot', 'min:1'],
            'defaults.language' => ['sometimes', 'required', Rule::in(['vi', 'en'])],
            'defaults.slot' => ['sometimes', 'required', Rule::enum(ContentSlot::class)],
        ];
    }
}
