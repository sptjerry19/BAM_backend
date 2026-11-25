<?php

namespace App\Services\ContentStudio\Video;

use App\Services\ContentStudio\Contracts\SpeechSynthesizer;

/**
 * Microsoft online voices through edge-tts (content-media/tts.py). The spoken text
 * leaves the machine; it is the script we are about to publish, nothing private.
 * The service is unofficial, so failures are treated as temporary.
 */
final class EdgeSpeechSynthesizer implements SpeechSynthesizer
{
    public function __construct(private readonly ToolRunner $tools) {}

    public function voice(): string
    {
        return 'edge-tts:'.config('content-studio.video.tts.voice');
    }

    public function synthesize(array $lines, string $workDir): array
    {
        $cfg = (array) config('content-studio.video.tts');
        $input = $workDir.'/lines.json';
        file_put_contents($input, json_encode($lines, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        $this->tools->run([
            (string) config('content-studio.video.python'), (string) $cfg['script'],
            '--input', $input, '--out', $workDir, '--voice', (string) $cfg['voice'],
        ], (int) $cfg['timeout_seconds']);

        $files = [];
        foreach ($lines as $line) {
            $path = sprintf('%s/voice-%d.mp3', $workDir, $line['id']);
            if (! is_file($path) || filesize($path) === 0) {
                throw new VideoException('tts_missing', "No audio was produced for line {$line['id']}.", retryable: true);
            }
            $files[$line['id']] = $path;
        }

        return $files;
    }
}
