<?php

namespace App\Http\Requests\ContentStudio;

use App\Http\Requests\Concerns\HasApiValidationMessages;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\File;

class SourceMediaRequest extends FormRequest
{
    use HasApiValidationMessages;

    public function rules(): array
    {
        return [
            'video' => ['required', File::types(['mp4', 'mov', 'mkv', 'webm'])->max((int) ceil(config('content-studio.reup.max_bytes') / 1024))],
            'basis' => ['required', 'string', 'max:100'],
        ];
    }
}
