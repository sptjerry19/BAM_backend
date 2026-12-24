<?php

namespace App\Http\Requests\Badminton;

use App\Http\Requests\Concerns\HasApiValidationMessages;
use Illuminate\Foundation\Http\FormRequest;

class ChannelMessageRequest extends FormRequest
{
    use HasApiValidationMessages;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'body' => 'required|string|max:'.config('badminton.channel.max_length'),
            'client_message_id' => 'required|uuid',
        ];
    }
}
