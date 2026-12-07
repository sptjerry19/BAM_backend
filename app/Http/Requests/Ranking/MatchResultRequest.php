<?php

namespace App\Http\Requests\Ranking;

use App\Http\Requests\Concerns\HasApiValidationMessages;
use Illuminate\Foundation\Http\FormRequest;

class MatchResultRequest extends FormRequest
{
    use HasApiValidationMessages;

    public function rules(): array
    {
        if ($this->isMethod('POST')) {
            return $this->result();
        }

        return [
            'revision' => ['required', 'integer', 'min:1'],
            'action' => ['required', 'in:edit,approve,cancel'],
        ] + ($this->input('action') === 'edit' ? $this->result() : ['note' => ['nullable', 'string', 'max:500']]);
    }

    private function result(): array
    {
        return [
            'first_id' => ['required', 'integer', 'exists:members,id'],
            'second_id' => ['required', 'integer', 'different:first_id', 'exists:members,id'],
            'winner_id' => ['required', 'integer', 'in:'.$this->integer('first_id').','.$this->integer('second_id')],
            'played_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.now('Asia/Ho_Chi_Minh')->toDateString()],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }
}
