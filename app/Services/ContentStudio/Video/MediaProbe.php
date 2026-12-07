<?php

namespace App\Services\ContentStudio\Video;

/** What a media file really contains, according to ffprobe (never the file extension). */
class MediaProbe
{
    public function __construct(private readonly ToolRunner $tools) {}

    /** Length in seconds of any media file, including audio only. */
    public function duration(string $path): float
    {
        $out = $this->tools->run([
            (string) config('content-studio.video.ffprobe'), '-v', 'error', '-show_entries', 'format=duration', '-of', 'default=nw=1:nk=1', $path,
        ], 60);
        $seconds = (float) trim($out);
        if ($seconds <= 0) {
            throw new VideoException('no_duration', 'The audio file has no duration.', retryable: true);
        }

        return $seconds;
    }

    /**
     * @return array{duration: float, width: int, height: int, video_codec: string, pix_fmt: string, fps: float,
     *               has_audio: bool, audio_codec: ?string, container: string}
     *
     * @throws VideoException when it is not a decodable video
     */
    public function probe(string $path): array
    {
        $out = $this->tools->run([
            (string) config('content-studio.video.ffprobe'), '-v', 'error', '-print_format', 'json', '-show_format', '-show_streams', $path,
        ], 60);

        $json = json_decode($out, true);
        $streams = collect($json['streams'] ?? []);
        // cover art is a "video" stream too; it is not a video
        $video = $streams->first(fn ($s) => ($s['codec_type'] ?? '') === 'video' && empty($s['disposition']['attached_pic']));
        $audio = $streams->first(fn ($s) => ($s['codec_type'] ?? '') === 'audio');
        $duration = (float) ($json['format']['duration'] ?? 0);

        if ($video === null || $duration <= 0 || (int) ($video['width'] ?? 0) <= 0) {
            throw new VideoException('not_a_video', 'The file has no decodable video stream with a duration.');
        }

        [$num, $den] = array_pad(explode('/', (string) ($video['avg_frame_rate'] ?? '0/1')), 2, '1');

        return [
            'duration' => round($duration, 3),
            'width' => (int) $video['width'],
            'height' => (int) $video['height'],
            'video_codec' => (string) ($video['codec_name'] ?? ''),
            'pix_fmt' => (string) ($video['pix_fmt'] ?? ''),
            'fps' => (float) $den > 0 ? round((float) $num / (float) $den, 3) : 0.0,
            'has_audio' => $audio !== null,
            'audio_codec' => $audio['codec_name'] ?? null,
            'container' => (string) ($json['format']['format_name'] ?? ''),
        ];
    }
}
