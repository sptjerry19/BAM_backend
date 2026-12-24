<?php

namespace App\Services\ContentStudio\Publishing;

use App\Services\ContentStudio\Quality\TextRules;

/**
 * What the creator chose for one post, checked against TikTok's rules and the
 * creator's current settings. Nothing here has a "helpful" default: privacy must be
 * picked, interactions are off unless switched on, consent must be given.
 */
final class PublishOptions
{
    private const VIDEO_CAPTION_MAX = 2200;

    private const PHOTO_TITLE_MAX = 90;

    private const PHOTO_TEXT_MAX = 4000;

    public function __construct(private readonly TextRules $rules) {}

    /**
     * @param  array<string, mixed>  $input
     * @param  array<string, mixed>  $creator  fresh creator_info
     * @param  list<string>  $accepted  quality findings the reviewer already accepted
     * @return array<string, mixed> normalised options
     *
     * @throws PublishException
     */
    public function validate(array $input, array $creator, bool $video, ?float $duration, array $accepted): array
    {
        $problems = [];
        $o = [
            'privacy_level' => (string) ($input['privacy_level'] ?? ''),
            'allow_comment' => ($input['allow_comment'] ?? false) === true,
            'allow_duet' => $video && ($input['allow_duet'] ?? false) === true,
            'allow_stitch' => $video && ($input['allow_stitch'] ?? false) === true,
            'commercial' => ($input['commercial'] ?? false) === true,
            'your_brand' => ($input['your_brand'] ?? false) === true,
            'branded_content' => ($input['branded_content'] ?? false) === true,
            'title' => trim((string) ($input['title'] ?? '')),
            'caption' => trim((string) ($input['caption'] ?? '')),
            'ai_generated' => ($input['ai_generated'] ?? false) === true,
            'auto_add_music' => ! $video && ($input['auto_add_music'] ?? false) === true,
        ];
        if (! $o['commercial']) {
            $o['your_brand'] = $o['branded_content'] = false;
        }

        if (($input['consent'] ?? false) !== true) {
            $problems[] = 'the creator has not consented to this upload';
        }
        if (! in_array($o['privacy_level'], (array) ($creator['privacy_level_options'] ?? []), true)) {
            $problems[] = 'choose one of the privacy levels TikTok offers for this account';
        }
        foreach (['comment' => 'allow_comment', 'duet' => 'allow_duet', 'stitch' => 'allow_stitch'] as $name => $key) {
            if ($o[$key] && ($creator["{$name}_disabled"] ?? false)) {
                $problems[] = "{$name} is switched off in the account settings";
            }
        }
        if ($o['commercial'] && ! $o['your_brand'] && ! $o['branded_content']) {
            $problems[] = 'say whether the content promotes yourself, a third party, or both';
        }
        if ($o['branded_content'] && $o['privacy_level'] === 'SELF_ONLY') {
            $problems[] = 'branded content visibility cannot be set to private';
        }

        if ($video) {
            if ($this->length($o['caption']) > self::VIDEO_CAPTION_MAX) {
                $problems[] = 'the caption is longer than '.self::VIDEO_CAPTION_MAX.' characters';
            }
            $max = (int) ($creator['max_video_post_duration_sec'] ?? 0);
            if ($duration !== null && $max > 0 && $duration > $max) {
                $problems[] = "this account may post videos up to {$max}s";
            }
        } else {
            if ($this->length($o['title']) > self::PHOTO_TITLE_MAX) {
                $problems[] = 'the title is longer than '.self::PHOTO_TITLE_MAX.' characters';
            }
            if ($this->length($o['caption']) > self::PHOTO_TEXT_MAX) {
                $problems[] = 'the description is longer than '.self::PHOTO_TEXT_MAX.' characters';
            }
        }

        // the texts are editable on the publish screen, so the editorial rules are applied again
        $text = $o['title']."\n".$o['caption'];
        $forbidden = $this->rules->findPhrases((array) config('content-studio.editorial.forbidden_phrases'), $text);
        if ($forbidden !== [] && ! in_array('claims', $accepted, true)) {
            $problems[] = 'unsupported claim in the text: '.implode(', ', $forbidden);
        }
        $disclosure = (string) config('content-studio.editorial.disclosure_text');
        if (config('content-studio.editorial.disclosure_required') && ! str_contains($o['caption'], $disclosure)) {
            $problems[] = "the caption must contain {$disclosure}";
        }

        if ($problems !== []) {
            throw new PublishException('invalid_options', implode('; ', $problems));
        }

        return $o;
    }

    /** @param array<string, mixed> $o @return array<string, mixed> post_info for the TikTok request */
    public function postInfo(array $o, bool $video): array
    {
        $common = [
            'privacy_level' => $o['privacy_level'],
            'disable_comment' => ! $o['allow_comment'],
            'brand_content_toggle' => $o['branded_content'],
            'brand_organic_toggle' => $o['your_brand'],
        ];

        return $video
            ? $common + ['title' => $o['caption'], 'disable_duet' => ! $o['allow_duet'], 'disable_stitch' => ! $o['allow_stitch'], 'is_aigc' => $o['ai_generated']]
            : $common + ['title' => $o['title'], 'description' => $o['caption'], 'auto_add_music' => $o['auto_add_music']];
    }

    /** TikTok counts UTF-16 code units: an emoji is two. */
    private function length(string $text): int
    {
        return intdiv(strlen(mb_convert_encoding($text, 'UTF-16LE', 'UTF-8')), 2);
    }
}
