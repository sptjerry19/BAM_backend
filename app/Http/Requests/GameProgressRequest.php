<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasApiValidationMessages;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class GameProgressRequest extends FormRequest
{
    use HasApiValidationMessages;

    private const MAX_KIB = 64;

    private const MAX_DEPTH = 64;

    private string $encoded = '';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'version' => ['required', 'integer:strict', 'min:0'],
            'data' => ['present', 'array', $this->checkData(...)],
        ];
    }

    /** The validated `data` object as JSON, ready to store. */
    public function encodedData(): string
    {
        return $this->encoded;
    }

    /**
     * Checks the body as sent: the parsed input cannot tell `{}` from `[]`,
     * and its strings have been trimmed and nulled by the global middleware.
     */
    private function checkData(string $attribute, mixed $value, Closure $fail): void
    {
        $data = json_decode($this->getContent(), false, self::MAX_DEPTH)?->data ?? null;
        $encoded = is_object($data)
            ? json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION)
            : false;

        if ($encoded === false) {
            $fail(__('messages.validation_error'));
        } elseif (strlen($encoded) > self::MAX_KIB * 1024) {
            $fail(__('messages.validation.max.file', ['attribute' => $attribute, 'max' => self::MAX_KIB]));
        } else {
            $this->encoded = $encoded;
        }
    }
}
