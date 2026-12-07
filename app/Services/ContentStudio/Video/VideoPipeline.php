<?php

namespace App\Services\ContentStudio\Video;

use App\Models\ContentStudio\ContentItem;
use App\Services\ContentStudio\Contracts\Transcriber;
use App\Services\ContentStudio\Rights\RightsGate;

/**
 * The preparation steps of a video item (rendering, QC and export live with their own
 * services). Each method is safe to run again and returns the step output.
 */
final class VideoPipeline
{
    public function __construct(
        private readonly SourceLibrary $library,
        private readonly RightsGate $rights,
        private readonly VideoProducer $producer,
        private readonly VideoComposer $composer,
        private readonly Transcriber $transcriber,
        private readonly VideoScriptWriter $writer,
    ) {}

    /** May this item use its footage at all? @return array{verdict: string, reason: ?string} */
    public function verify(ContentItem $item): array
    {
        $blocked = fn (string $reason) => ['verdict' => 'blocked', 'reason' => $reason];

        $source = $this->producer->sourceOf($item);
        if ($source === null) {
            return $blocked('no_source: the item has no source video');
        }
        $problems = $this->rights->problems($source);
        if ($problems !== []) {
            return $blocked('blocked_rights: '.implode('; ', $problems));
        }
        $asset = $this->library->asset($source);
        if ($asset === null) {
            return $blocked("source_missing: source {$source->id} has no stored file");
        }
        try {
            $this->producer->clip($item, $asset);
        } catch (VideoException $e) {
            return $blocked("{$e->reasonCode}: {$e->getMessage()}");
        }

        return ['verdict' => 'ok', 'reason' => null];
    }

    /**
     * The lines to narrate: our own commentary when the item carries one, otherwise the
     * speech of the clip. No speech and no commentary means there is nothing honest to say.
     *
     * @return array{verdict: string, reason: ?string, mode: string, language: ?string, low_confidence: bool, segments: list<array{start: float, end: float, text: string}>}
     */
    public function transcript(ContentItem $item): array
    {
        $source = $this->producer->sourceOf($item) ?? throw new VideoException('no_source', 'The item has no source video.');
        $asset = $this->library->asset($source) ?? throw new VideoException('source_missing', "Source {$source->id} has no stored file.");
        $clip = $this->producer->clip($item, $asset);
        $result = ['verdict' => 'ok', 'reason' => null, 'mode' => 'translation', 'language' => null, 'low_confidence' => false, 'segments' => []];

        $commentary = array_values((array) ($item->brief_json['commentary'] ?? []));
        if ($commentary !== []) {
            return ['mode' => 'commentary', 'language' => 'vi', 'segments' => $commentary] + $result;
        }

        $noSpeech = ['verdict' => 'blocked', 'reason' => 'no_speech: the clip has no usable speech; create it again with --commentary'] + $result;

        return WorkDirectory::with(function (string $work) use ($asset, $clip, $result, $noSpeech) {
            $local = $work.'/source.'.pathinfo($asset->path, PATHINFO_EXTENSION);
            $this->library->copyTo($asset, $local);
            if (! $this->composer->hasAudio($local)) {
                return $noSpeech;
            }
            $audio = $work.'/clip.wav';
            $this->composer->extractAudio($local, $clip['start'], $clip['length'], $audio);

            $transcript = $this->transcriber->transcribe($audio, $work);
            $cfg = (array) config('content-studio.video.whisper');
            $kept = array_values(array_filter($transcript['segments'], fn (array $s) => trim((string) $s['text']) !== ''
                && (float) $s['no_speech_prob'] <= $cfg['max_no_speech_prob']
                && (float) $s['start'] < $clip['length']));
            if ($kept === []) {
                return $noSpeech;
            }

            return [
                'language' => $transcript['language'],
                'low_confidence' => min(array_column($kept, 'avg_logprob')) < $cfg['min_avg_logprob'],
                'segments' => array_map(fn (array $s) => [
                    'start' => round(max(0, (float) $s['start']), 3),
                    'end' => round(min($clip['length'], (float) $s['end']), 3),
                    'text' => trim((string) $s['text']),
                ], $kept),
            ] + $result;
        });
    }

    /**
     * Write the script onto the item. A script that already exists (a retried item) is
     * kept, so a retry does not pay for the translation again.
     *
     * @param  array{mode: string, low_confidence: bool, segments: list<array{start: float, end: float, text: string}>}  $transcript
     * @return array{verdict: string, reason: ?string, lines: int, reused: bool}
     */
    public function script(ContentItem $item, array $transcript): array
    {
        if (! empty($item->script_json['segments'])) {
            return ['verdict' => 'ok', 'reason' => null, 'lines' => count($item->script_json['segments']), 'reused' => true];
        }
        $source = $this->producer->sourceOf($item) ?? throw new VideoException('no_source', 'The item has no source video.');
        $script = $this->writer->write($item, $source, $transcript['mode'], $transcript['segments']);

        $item->forceFill([
            'title' => $script['title'],
            'hook' => $script['hook'],
            'caption' => $script['caption'],
            'hashtags_json' => $script['hashtags'],
            'script_json' => ['mode' => $transcript['mode'], 'segments' => $script['segments']],
            'brief_json' => array_merge($item->brief_json ?? [], [
                'review_reason' => $script['review_reason'],
                'prompt_version' => $script['prompt_version'],
                'model' => $script['model'],
                'mock' => $script['mock'],
                'transcript_low_confidence' => $transcript['low_confidence'],
            ]),
        ])->save();

        return ['verdict' => 'ok', 'reason' => null, 'lines' => count($script['segments']), 'reused' => false];
    }
}
