<?php

namespace App\Console\Commands\ContentStudio;

use App\Services\ContentStudio\Contracts\Transcriber;
use App\Services\ContentStudio\Video\MediaProbe;
use App\Services\ContentStudio\Video\SubtitleBuilder;
use App\Services\ContentStudio\Video\VideoComposer;
use App\Services\ContentStudio\Video\VideoException;
use App\Services\ContentStudio\Video\WorkDirectory;
use Illuminate\Console\Command;

/**
 * How long speech recognition and rendering take on THIS machine, to choose the
 * Whisper model and limits. Touches no database and publishes nothing.
 */
class BenchmarkVideo extends Command
{
    protected $signature = 'content:benchmark-video {--file= : Any video you may process locally} {--seconds=60 : Length to test} {--skip-transcribe}';

    protected $description = 'Measure transcription and 9:16 render time on this machine';

    public function handle(MediaProbe $probe, VideoComposer $composer, SubtitleBuilder $subtitles): int
    {
        $file = realpath((string) $this->option('file'));
        if ($file === false) {
            $this->error('Pass --file=<video>.');

            return self::FAILURE;
        }

        try {
            return WorkDirectory::with(function (string $work) use ($file, $probe, $composer, $subtitles) {
                $info = $probe->probe($file);
                $length = min((float) $this->option('seconds'), $info['duration']);
                $local = $work.'/source.'.pathinfo($file, PATHINFO_EXTENSION);
                copy($file, $local);
                $this->line(sprintf('source: %.1fs %dx%d; testing %.1fs', $info['duration'], $info['width'], $info['height'], $length));

                if (! $this->option('skip-transcribe') && $info['has_audio']) {
                    $composer->extractAudio($local, 0, $length, $work.'/clip.wav');
                    $transcriber = app(Transcriber::class);
                    $started = microtime(true);
                    $result = $transcriber->transcribe($work.'/clip.wav', $work);
                    $took = microtime(true) - $started;
                    $this->info(sprintf('transcribe (%s): %.1fs = %.2fx real time, %d lines, language %s',
                        config('content-studio.video.whisper.model'), $took, $took / $length, count($result['segments']), $result['language'] ?? '?'));
                }

                file_put_contents($work.'/'.VideoComposer::SUBTITLES, $subtitles->build([['start' => 0, 'end' => $length, 'text' => 'Đo tốc độ dựng video trên máy này']]));
                $started = microtime(true);
                $out = $composer->compose($work, basename($local), 0, $length, [], $info['has_audio']);
                $took = microtime(true) - $started;
                $this->info(sprintf('render 9:16: %.1fs = %.2fx real time, %.1f MB', $took, $took / $length, filesize($out) / 1048576));

                return self::SUCCESS;
            });
        } catch (VideoException $e) {
            $this->error("{$e->reasonCode}: {$e->getMessage()}");

            return self::FAILURE;
        }
    }
}
