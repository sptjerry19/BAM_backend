<?php

namespace App\Services\ContentStudio\Video;

/**
 * The FFmpeg step: the clip on a blurred 9:16 canvas (nothing of the court is cropped
 * away), burned-in subtitles, voice-over lines on their times and, only when the
 * licence covers it, the original sound turned down underneath.
 *
 * Everything runs inside the working directory with fixed relative names, so no path
 * or text ever has to be escaped into the filter graph.
 */
final class VideoComposer
{
    public const SUBTITLES = 'subs.ass';

    public const OUTPUT = 'video.mp4';

    public function __construct(private readonly ToolRunner $tools) {}

    /**
     * @param  list<array{file: string, start: float, speed: float}>  $voices
     * @return string path of the rendered file
     *
     * @throws VideoException
     */
    public function compose(string $workDir, string $source, float $clipStart, float $length, array $voices, bool $keepOriginalAudio): string
    {
        $this->copyFonts($workDir.'/fonts');

        $this->tools->run(
            $this->command($source, $clipStart, $length, $voices, $keepOriginalAudio),
            (int) config('content-studio.video.render_timeout_seconds'),
            $workDir,
        );

        $out = $workDir.'/'.self::OUTPUT;
        if (! is_file($out) || filesize($out) === 0) {
            throw new VideoException('render_empty', 'FFmpeg reported success but wrote no video.', retryable: true);
        }

        return $out;
    }

    /**
     * @param  list<array{file: string, start: float, speed: float}>  $voices
     * @return list<string>
     */
    public function command(string $source, float $clipStart, float $length, array $voices, bool $keepOriginalAudio): array
    {
        $cfg = (array) config('content-studio.video');
        $w = (int) $cfg['width'];
        $h = (int) $cfg['height'];
        $seconds = number_format($length, 3, '.', '');

        $command = [
            (string) $cfg['ffmpeg'], '-nostdin', '-y', '-hide_banner', '-loglevel', 'error',
            '-ss', number_format($clipStart, 3, '.', ''), '-t', $seconds, '-i', $source,
            // a silent bed of exactly the clip length: the mix is as long as the picture
            '-f', 'lavfi', '-t', $seconds, '-i', 'anullsrc=r=48000:cl=stereo',
        ];
        foreach ($voices as $voice) {
            array_push($command, '-i', $voice['file']);
        }

        $graph = [
            "[0:v]fps={$cfg['fps']},split=2[bg][fg]",
            // blur a small copy: same look, a fraction of the CPU time
            "[bg]scale=270:480:force_original_aspect_ratio=increase,crop=270:480,boxblur=8:2,scale={$w}:{$h}[blur]",
            "[fg]scale={$w}:{$h}:force_original_aspect_ratio=decrease:force_divisible_by=2[front]",
            '[blur][front]overlay=(W-w)/2:(H-h)/2,setsar=1,ass='.self::SUBTITLES.':fontsdir=fonts,format=yuv420p[v]',
        ];

        $mix = ['[1:a]'];
        if ($keepOriginalAudio) {
            $graph[] = '[0:a]aresample=48000,volume='.number_format((float) $cfg['original_audio_volume'], 2, '.', '').'[orig]';
            $mix[] = '[orig]';
        }
        foreach ($voices as $i => $voice) {
            $input = $i + 2;
            $delay = (int) round($voice['start'] * 1000);
            $graph[] = "[{$input}:a]aresample=48000,atempo=".number_format($voice['speed'], 3, '.', '').",adelay={$delay}:all=1[voice{$i}]";
            $mix[] = "[voice{$i}]";
        }
        $graph[] = implode('', $mix).'amix=inputs='.count($mix).':duration=first:normalize=0,loudnorm=I=-16:TP=-1.5:LRA=11,aresample=48000[a]';

        return [...$command,
            '-filter_complex', implode(';', $graph),
            '-map', '[v]', '-map', '[a]', '-t', $seconds,
            '-c:v', 'libx264', '-preset', 'veryfast', '-crf', '23', '-pix_fmt', 'yuv420p', '-threads', (string) $cfg['threads'],
            '-c:a', 'aac', '-b:a', '128k', '-ar', '48000', '-movflags', '+faststart',
            self::OUTPUT,
        ];
    }

    public function hasAudio(string $source): bool
    {
        return trim($this->tools->run([
            (string) config('content-studio.video.ffprobe'), '-v', 'error', '-select_streams', 'a',
            '-show_entries', 'stream=index', '-of', 'csv=p=0', $source,
        ], 60)) !== '';
    }

    /** Extract the sound of the clip for the transcriber (16 kHz mono). */
    public function extractAudio(string $source, float $clipStart, float $length, string $destination): void
    {
        $this->tools->run([
            (string) config('content-studio.video.ffmpeg'), '-nostdin', '-y', '-hide_banner', '-loglevel', 'error',
            '-ss', number_format($clipStart, 3, '.', ''), '-t', number_format($length, 3, '.', ''), '-i', $source,
            '-vn', '-ac', '1', '-ar', '16000', $destination,
        ], 300);
    }

    private function copyFonts(string $directory): void
    {
        if (! is_dir($directory) && ! mkdir($directory, 0775, true) && ! is_dir($directory)) {
            throw new VideoException('workdir', "Cannot create {$directory}.", retryable: true);
        }
        foreach (glob(rtrim((string) config('content-studio.video.subtitle.font_dir'), '/\\').'/*.ttf') ?: [] as $font) {
            copy($font, $directory.'/'.basename($font));
        }
    }
}
