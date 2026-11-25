<?php

namespace Tests\Concerns;

use App\Enums\ContentStudio\RightsStatus;
use App\Models\ContentStudio\ContentSource;
use App\Services\ContentStudio\Contracts\SpeechSynthesizer;
use App\Services\ContentStudio\Contracts\Transcriber;
use App\Services\ContentStudio\Rights\RightsGate;
use App\Services\ContentStudio\Video\SourceLibrary;
use Symfony\Component\Process\Process;

/**
 * Real source videos made by FFmpeg, real renders; only speech recognition and the
 * online voice are replaced. Needs ffmpeg and ffprobe on the PATH.
 */
trait MakesVideoSources
{
    /** @var list<string> */
    private array $videoFiles = [];

    protected function useVideoTools(): void
    {
        $probe = new Process(['ffmpeg', '-hide_banner', '-filters']);
        $probe->run();
        if (! $probe->isSuccessful() || ! str_contains($probe->getOutput(), ' ass ')) {
            $this->markTestSkipped('ffmpeg with libass is not installed.');
        }
        config([
            // small frames keep the real renders quick
            'content-studio.video.width' => 360,
            'content-studio.video.height' => 640,
            'content-studio.video.threads' => 2,
            'content-studio.queues.media_connection' => 'sync',
        ]);
    }

    protected function tearDownMakesVideoSources(): void
    {
        foreach ($this->videoFiles as $file) {
            @unlink($file);
        }
    }

    protected function videoFile(float $seconds = 6, bool $audio = true, string $size = '640x360', int $tone = 440): string
    {
        $path = sys_get_temp_dir().'/cs-test-'.uniqid().'.mp4';
        $command = ['ffmpeg', '-nostdin', '-y', '-loglevel', 'error', '-f', 'lavfi', '-i', "testsrc=size={$size}:rate=25:duration={$seconds}"];
        if ($audio) {
            array_push($command, '-f', 'lavfi', '-i', "sine=frequency={$tone}:duration={$seconds}", '-c:a', 'aac', '-shortest');
        }
        array_push($command, '-c:v', 'libx264', '-preset', 'ultrafast', '-pix_fmt', 'yuv420p', $path);
        (new Process($command))->setTimeout(60)->mustRun();

        return $this->videoFiles[] = $path;
    }

    /** @return array<string, mixed> */
    protected function evidence(array $over = []): array
    {
        return $over + [
            'granted_by' => 'Chủ video', 'evidence' => 'Tin nhắn đồng ý ngày 20/11', 'platforms' => ['tiktok'],
            'allow_edit' => true, 'allow_commercial' => true, 'allow_original_audio' => true,
        ];
    }

    protected function storedSource(bool $licensed = true, bool $audio = true, float $seconds = 6): ContentSource
    {
        static $n = 0;
        $n++;
        $library = app(SourceLibrary::class);
        $source = $library->register("https://creator.example/videos/{$n}-".uniqid(), 'Creator '.$n, 'Pha cầu '.$n);
        $library->ingest($source, $this->videoFile($seconds, $audio, tone: 300 + $n * 7), 'sent by the creator');
        if ($licensed) {
            app(RightsGate::class)->change($source, RightsStatus::Licensed, $this->evidence(), 'test');
        }

        return $source->refresh();
    }

    /** @param list<array<string, mixed>>|null $segments */
    protected function fakeTranscriber(?array $segments = null, float $logprob = -0.2): void
    {
        $segments ??= [
            ['start' => 0.2, 'end' => 2.4, 'text' => 'Move back to the centre.', 'avg_logprob' => $logprob, 'no_speech_prob' => 0.05],
            ['start' => 2.8, 'end' => 5.5, 'text' => 'Then hit the shuttle early.', 'avg_logprob' => $logprob, 'no_speech_prob' => 0.05],
        ];
        $this->app->instance(Transcriber::class, new class($segments) implements Transcriber
        {
            public int $calls = 0;

            public function __construct(private array $segments) {}

            public function transcribe(string $audioPath, string $workDir): array
            {
                $this->calls++;
                if (! is_file($audioPath) || filesize($audioPath) < 1000) {
                    throw new \RuntimeException('no audio was extracted');
                }

                return ['language' => 'en', 'segments' => $this->segments];
            }
        });
    }

    /** A "voice" that is a beep of a chosen length, as mp3 like the real service. */
    protected function fakeVoice(float $seconds = 1.2): void
    {
        $this->app->instance(SpeechSynthesizer::class, new class($seconds) implements SpeechSynthesizer
        {
            public function __construct(private float $seconds) {}

            public function voice(): string
            {
                return 'fake-voice';
            }

            public function synthesize(array $lines, string $workDir): array
            {
                $files = [];
                foreach ($lines as $line) {
                    $files[$line['id']] = $path = "{$workDir}/voice-{$line['id']}.mp3";
                    (new Process(['ffmpeg', '-nostdin', '-y', '-loglevel', 'error', '-f', 'lavfi', '-i', "sine=frequency=900:duration={$this->seconds}", $path]))->mustRun();
                }

                return $files;
            }
        });
    }
}
