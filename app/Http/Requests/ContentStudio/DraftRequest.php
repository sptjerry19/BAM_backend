<?php

namespace App\Http\Requests\ContentStudio;

use App\Enums\ContentStudio\ContentSlot;
use App\Http\Requests\Concerns\HasApiValidationMessages;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DraftRequest extends FormRequest
{
    use HasApiValidationMessages;

    public function rules(): array
    {
        $creating = $this->isMethod('POST');
        $video = $creating ? $this->input('content_type') === 'video' : $this->route('item')->content_type === 'video';

        $fields = [
            'title' => [$creating && $video ? 'nullable' : 'required', 'string', 'max:191'],
            'hook' => ['nullable', 'string', 'max:500'],
            'caption' => [$creating && $video ? 'nullable' : 'required', 'string', 'max:2200'],
            'hashtags' => ['sometimes', 'array', 'max:10'],
            'hashtags.*' => ['string', 'max:40', 'distinct'],
        ];

        if (! $video) {
            $fields += [
                'slides' => ['required', 'array', 'min:2', 'max:12'],
                'slides.*' => ['array:heading,body'],
                'slides.*.heading' => ['required', 'string', 'max:100'],
                'slides.*.body' => ['nullable', 'string', 'max:280'],
            ];
        } elseif (! $creating) {
            $fields += [
                'segments' => ['required', 'array', 'min:1', 'max:'.config('content-studio.video.script_limits.segments_max')],
                'segments.*' => ['array:start,end,text'],
                'segments.*.start' => ['required', 'numeric', 'min:0'],
                'segments.*.end' => ['required', 'numeric', 'gt:segments.*.start'],
                'segments.*.text' => ['required', 'string', 'max:'.config('content-studio.video.script_limits.segment_chars_max')],
            ];
        }

        if (! $creating) {
            return $fields + ['lock_version' => ['required', 'integer', 'min:0']];
        }

        return $fields + [
            'request_id' => ['required', 'uuid'],
            'content_type' => ['required', Rule::in(['carousel', 'video'])],
            'slot' => $video ? ['nullable', Rule::in(['tutorial'])] : ['nullable', Rule::enum(ContentSlot::class)],
            'language' => $video ? ['nullable', Rule::in(['vi'])] : ['nullable', Rule::in(['vi', 'en'])],
            'brief' => ['required', 'string', 'max:2000'],
            'proposed_publish_at' => ['nullable', 'date_format:Y-m-d\TH:i:sP'],
            'mock' => ['sometimes', 'boolean'],
            'source_ids' => [$video ? 'required' : 'nullable', 'array', $video ? 'size:1' : 'max:10'],
            'source_ids.*' => ['integer', 'distinct', 'exists:content_sources,id'],
            'product_ids' => ['nullable', 'array', 'max:5'],
            'product_ids.*' => ['integer', 'distinct', 'exists:products,id'],
            'clip_start' => $video ? ['nullable', 'numeric', 'min:0'] : ['prohibited'],
            'clip_end' => $video ? ['nullable', 'numeric', 'min:0.1'] : ['prohibited'],
        ];
    }
}
