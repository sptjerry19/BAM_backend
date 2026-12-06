<?php

namespace App\Services\ContentStudio\Video;

use App\Enums\ContentStudio\RightsStatus;
use App\Models\ContentStudio\ContentItem;
use App\Models\ContentStudio\ContentSource;
use App\Services\ContentStudio\Ai\AiException;
use App\Services\ContentStudio\Ai\AiRequest;
use App\Services\ContentStudio\Ai\BudgetGuard;
use App\Services\ContentStudio\Ai\MockAiClient;
use App\Services\ContentStudio\Ai\OpenAIGateway;
use App\Services\ContentStudio\Ai\PromptRepository;
use App\Services\ContentStudio\Quality\TextRules;

/**
 * Asks the model for the Vietnamese narration (or, for our own commentary, only the
 * title and caption) and checks the answer: the same lines in, the same lines out,
 * all within limits. Text limits are enforced here because the schema only fixes shape.
 */
final class VideoScriptWriter
{
    public function __construct(
        private readonly PromptRepository $prompts,
        private readonly BudgetGuard $budget,
        private readonly OpenAIGateway $gateway,
        private readonly MockAiClient $mock,
        private readonly TextRules $rules,
    ) {}

    /** Every line comes back in the answer, so its size grows with the clip. */
    private function outputTokens(int $lines): int
    {
        $base = (int) config('content-studio.ai.max_output_tokens');

        return min(24000, $base + $lines * 170);
    }

    /**
     * @param  'translation'|'commentary'  $mode
     * @param  list<array{start: float, end: float, text: string}>  $segments
     * @return array{title: string, hook: string, caption: string, hashtags: list<string>, segments: list<array{start: float, end: float, text: string}>,
     *               review_reason: ?string, prompt_version: string, model: string, mock: bool}
     *
     * @throws AiException
     * @throws VideoException when the answer breaks the rules (asking again may help)
     */
    public function write(ContentItem $item, ContentSource $source, string $mode, array $segments): array
    {
        $limits = (array) config('content-studio.video.script_limits');
        if (count($segments) > $limits['segments_max']) {
            throw new VideoException('too_many_segments', 'The clip has '.count($segments).' lines of speech; choose a shorter clip.');
        }

        $prompt = $this->prompts->videoScript();
        $useMock = ! empty($item->brief_json['mock']);
        $this->budget->startRun();
        $result = ($useMock ? $this->mock : $this->gateway)->generateStructured(new AiRequest(
            purpose: 'video_script',
            model: (string) config('content-studio.ai.models.planner'),
            instructions: $prompt['instructions'],
            input: [
                'mode' => $mode,
                'editorial_brief' => $item->brief_json['editorial_brief'] ?? null,
                'source_title' => (string) $source->title,
                'creator' => (string) $source->creator,
                'segments' => array_map(fn (array $s, int $i) => [
                    'id' => $i,
                    'seconds' => round($s['end'] - $s['start'], 2),
                    'max_chars' => (int) $limits['segment_chars_max'],
                    'text' => $s['text'],
                ], $segments, array_keys($segments)),
            ],
            schemaName: 'video_script',
            schema: $prompt['schema'],
            promptVersion: $prompt['version'],
            contentItemId: $item->id,
            maxOutputTokens: $this->outputTokens(count($segments)),
            timeoutSeconds: (int) config('content-studio.video.script_timeout_seconds'),
        ));
        $value = $result->value;

        $texts = [];
        if ($mode === 'translation') {
            foreach ((array) ($value['segments'] ?? []) as $line) {
                $texts[(int) ($line['id'] ?? -1)] = trim((string) ($line['text'] ?? ''));
            }
            if (count($value['segments'] ?? []) !== count($segments) || array_diff(array_keys($segments), array_keys($texts)) !== []) {
                throw new VideoException('script_lines', 'The answer does not contain exactly the lines that were sent.', retryable: true);
            }
            foreach ($texts as $text) {
                if ($text === '' || mb_strlen($text) > $limits['segment_chars_max']) {
                    throw new VideoException('script_length', 'A translated line is empty or too long.', retryable: true);
                }
            }
        }

        $ed = (array) config('content-studio.editorial');
        $title = trim((string) ($value['title'] ?? ''));
        $hook = trim((string) ($value['hook'] ?? ''));
        $caption = $this->rules->stripHashtags(trim((string) ($value['caption'] ?? '')));
        $hashtags = array_values(array_unique(array_filter(array_map(
            fn ($t) => '#'.ltrim(preg_replace('/\s+/u', '', (string) $t) ?? '', '#'),
            (array) ($value['hashtags'] ?? []),
        ), fn (string $t) => $this->rules->validHashtag($t, (int) $ed['hashtag_max_length']))));

        if ($title === '' || mb_strlen($title) > $ed['title_max'] || $hook === '' || mb_strlen($hook) > $ed['hook_max'] || $caption === '') {
            throw new VideoException('script_text', 'Title, hook or caption is empty or too long.', retryable: true);
        }
        if (count($hashtags) < $ed['hashtags_min']) {
            throw new VideoException('script_hashtags', 'Not enough valid hashtags.', retryable: true);
        }

        // credit is added by code, so it cannot be forgotten or invented
        if ($source->creator && $source->rights_status !== RightsStatus::Owned) {
            $caption .= "\n\nNguồn video: {$source->creator}";
        }

        return [
            'title' => $title,
            'hook' => $hook,
            'caption' => $caption,
            'hashtags' => array_slice($hashtags, 0, (int) $ed['hashtags_max']),
            // our commentary is used word for word
            'segments' => array_map(fn (array $s, int $i) => [
                'start' => $s['start'], 'end' => $s['end'], 'text' => $mode === 'translation' ? $texts[$i] : $s['text'],
            ], $segments, array_keys($segments)),
            'review_reason' => ($r = trim((string) ($value['review_reason'] ?? ''))) === '' ? null : $r,
            'prompt_version' => $prompt['version'],
            'model' => $result->model,
            'mock' => $result->mock,
        ];
    }
}
