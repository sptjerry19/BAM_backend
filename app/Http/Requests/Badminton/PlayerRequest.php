<?php

namespace App\Http\Requests\Badminton;

use App\Http\Requests\Concerns\HasApiValidationMessages;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Changes to a game profile, which only its own member may make. */
class PlayerRequest extends FormRequest
{
    use HasApiValidationMessages;

    public function authorize(): bool
    {
        return (int) $this->route('user') === $this->user()->id;
    }

    public function rules(): array
    {
        [$min, $max] = config('badminton.name_length');

        return [
            // Whether the name is free is decided by the database when it is written.
            'username' => ['sometimes', 'required', 'string', 'alpha_dash', "min:$min", "max:$max"],
            'avatar' => ['sometimes', 'required', Rule::in(config('badminton.avatars'))],
            'hide_presence' => ['sometimes', 'required', 'boolean'],
        ];
    }
}
