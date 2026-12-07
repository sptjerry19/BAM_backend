<?php

namespace App\Services\ContentStudio\Video;

use App\Services\ContentStudio\Contracts\Transcriber;

/** faster-whisper on the CPU, inside the content-media container (content-media/transcribe.py). */
final class WhisperTranscriber implements Transcriber
{
    public function __construct(private readonly ToolRunner $tools) {}

    public function transcribe(string $audioPath, string $workDir): array
    {
        $cfg = (array) config('content-studio.video.whisper');
        $out = $workDir.'/transcript.json';

        $this->tools->run([
            (string) config('content-studio.video.python'), (string) $cfg['script'],
            '--input', $audioPath, '--out', $out, '--model', (string) $cfg['model'], '--compute-type', (string) $cfg['compute_type'],
        ], (int) $cfg['timeout_seconds']);

        $json = json_decode((string) @file_get_contents($out), true);
        if (! is_array($json) || ! is_array($json['segments'] ?? null)) {
            throw new VideoException('transcript_invalid', 'The transcriber did not write a readable transcript.', retryable: true);
        }

        return ['language' => $json['language'] ?? null, 'segments' => $json['segments']];
    }
}
