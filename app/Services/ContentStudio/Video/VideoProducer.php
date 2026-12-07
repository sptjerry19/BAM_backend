<?php

namespace App\Services\ContentStudio\Video;

use App\Models\ContentStudio\ContentAsset;
use App\Models\ContentStudio\ContentItem;
use App\Models\ContentStudio\ContentSource;
use App\Services\ContentStudio\Contracts\RenderOutput;
use App\Services\ContentStudio\Contracts\SpeechSynthesizer;
use App\Services\ContentStudio\Rights\RightsGate;
use Illuminate\Support\Facades\Storage;

/**
 * Turns a scripted video item into a stored 9:16 video:
 *
 *   {prefix}/items/{id}/v{n}/video.mp4   then   manifest.json (written LAST)
 *
 * The rights of the source are checked again here, right before its footage is used.
 */
final class VideoProducer implements RenderOutput
{
    public function __construct(
        private readonly SourceLibrary $library,
        private readonly RightsGate $rights,
        private readonly SpeechSynthesizer $speech,
        private readonly VoiceTimeline $timeline,
        private readonly SubtitleBuilder $subtitles,
        private readonly VideoComposer $composer,
        private readonly MediaProbe $probe,
    ) {}

    public function disk(): string
    {
        return (string) config('content-studio.storage.disk');
    }

    public function directory(ContentItem $item, int $version): string
    {
        return config('content-studio.storage.prefix')."/items/{$item->id}/v{$version}";
    }

    public function manifestPath(ContentItem $item, int $version): string
    {
        return $this->directory($item, $version).'/manifest.json';
    }

    public function currentVersion(ContentItem $item): int
    {
        return max(1, (int) ($item->brief_json['render_version'] ?? 1));
    }

    public function readManifest(ContentItem $item, int $version): ?array
    {
        $storage = Storage::disk($this->disk());
        $path = $this->manifestPath($item, $version);
        if (! $storage->exists($path)) {
            return null;
        }
        $manifest = json_decode((string) $storage->get($path), true);
        if (! is_array($manifest) || empty($manifest['video']['path']) || ! $storage->exists($manifest['video']['path'])) {
            return null;
        }

        return $manifest;
    }

    /** The one source whose footage the item is cut from. */
    public function sourceOf(ContentItem $item): ?ContentSource
    {
        return $item->sources()->wherePivot('usage', 'asset')->first();
    }

    /**
     * The part of the source the item uses.
     *
     * @return array{start: float, length: float}
     *
     * @throws VideoException
     */
    public function clip(ContentItem $item, ContentAsset $asset): array
    {
        $duration = ((int) $asset->duration_ms) / 1000;
        $start = (float) ($item->brief_json['clip']['start'] ?? 0);
        $end = $item->brief_json['clip']['end'] ?? null;
        $end = $end === null ? $duration : min((float) $end, $duration);
        $length = round($end - $start, 3);

        if ($start < 0 || $length < 1) {
            throw new VideoException('clip_invalid', "The clip {$start}s to {$end}s is not inside the {$duration}s source.");
        }
        $max = (int) config('content-studio.video.max_clip_seconds');
        if ($length > $max) {
            throw new VideoException('clip_too_long', "The clip lasts {$length}s; allowed: {$max}s. Choose --start and --end.");
        }

        return ['start' => $start, 'length' => $length];
    }

    /**
     * @return array{manifest: array<string, mixed>, version: int, reused: bool}
     *
     * @throws VideoException
     */
    public function produce(ContentItem $item, bool $force = false): array
    {
        $segments = array_values((array) ($item->script_json['segments'] ?? []));
        if ($segments === []) {
            throw new VideoException('no_script', 'The item has no script.');
        }
        $source = $this->sourceOf($item);
        if ($source === null) {
            throw new VideoException('no_source', 'The item has no source video.');
        }
        $problems = $this->rights->problems($source);
        if ($problems !== []) {
            throw new VideoException('blocked_rights', 'blocked_rights: '.implode('; ', $problems));
        }
        $asset = $this->library->asset($source) ?? throw new VideoException('source_missing', "Source {$source->id} has no stored file.");
        $clip = $this->clip($item, $asset);
        $keepOriginal = $this->rights->allowsOriginalAudio($source);

        $hash = hash('sha256', json_encode([$segments, $clip, $asset->checksum_sha256, $this->speech->voice(), $keepOriginal]));
        $version = $this->currentVersion($item);
        $existing = $this->readManifest($item, $version);
        if ($existing !== null && ! $force && ($existing['spec_hash'] ?? null) === $hash) {
            return ['manifest' => $existing, 'version' => $version, 'reused' => true];
        }
        if ($existing !== null) {
            $version++;
            $item->forceFill(['brief_json' => array_merge($item->brief_json ?? [], ['render_version' => $version])])->save();
        }

        $manifest = WorkDirectory::with(function (string $work) use ($item, $source, $asset, $clip, $segments, $keepOriginal, $hash, $version) {
            $local = $work.'/source.'.pathinfo($asset->path, PATHINFO_EXTENSION);
            $this->library->copyTo($asset, $local);
            $keepOriginal = $keepOriginal && $this->probe->probe($local)['has_audio'];

            $files = $this->speech->synthesize(
                array_map(fn (array $s, int $i) => ['id' => $i, 'text' => (string) $s['text']], $segments, array_keys($segments)),
                $work,
            );
            $durations = array_map(fn (int $i) => $this->probe->duration($files[$i]), array_keys($segments));
            $placed = $this->timeline->place($segments, $durations, $clip['length']);

            $voices = [];
            $captions = [];
            foreach ($placed['lines'] as $i => $line) {
                $voices[] = ['file' => $files[$i], 'start' => $line['start'], 'speed' => $line['speed']];
                // a subtitle stays at least as long as the original moment, but never into the next line
                $until = max($line['end'], min((float) $segments[$i]['end'], $placed['lines'][$i + 1]['start'] ?? $clip['length']));
                $captions[] = ['start' => $line['start'], 'end' => $until, 'text' => $line['text']];
            }
            file_put_contents($work.'/'.VideoComposer::SUBTITLES, $this->subtitles->build($captions));

            $video = $this->composer->compose($work, basename($local), $clip['start'], $clip['length'], $voices, $keepOriginal);

            return $this->store($item, $version, $video, [
                'driver' => 'ffmpeg',
                'voice' => $this->speech->voice(),
                'spec_hash' => $hash,
                'prompt_version' => $item->brief_json['prompt_version'] ?? null,
                'source_id' => $source->id,
                'source_sha256' => $asset->checksum_sha256,
                'clip' => $clip,
                'original_audio' => $keepOriginal,
                'lines' => $placed['lines'],
                'late_lines' => $placed['late'],
                'cut_lines' => $placed['cut'],
            ]);
        });

        return ['manifest' => $manifest, 'version' => $version, 'reused' => false];
    }

    /** @param array<string, mixed> $details @return array<string, mixed> */
    private function store(ContentItem $item, int $version, string $file, array $details): array
    {
        $info = $this->probe->probe($file);
        $storage = Storage::disk($this->disk());
        $path = $this->directory($item, $version).'/video.mp4';
        $sha = hash_file('sha256', $file);
        $bytes = (int) filesize($file);

        $stream = fopen($file, 'rb');
        $written = $storage->put($path, $stream);
        if (is_resource($stream)) {
            fclose($stream);
        }
        if (! $written) {
            throw new VideoException('storage_failed', 'The rendered video could not be stored.', retryable: true);
        }

        ContentAsset::updateOrCreate(
            ['content_item_id' => $item->id, 'kind' => 'video', 'path' => $path],
            [
                'source_id' => $details['source_id'], 'storage_disk' => $this->disk(), 'checksum_sha256' => $sha, 'mime' => 'video/mp4',
                'bytes' => $bytes, 'width' => $info['width'], 'height' => $info['height'], 'duration_ms' => (int) round($info['duration'] * 1000),
                // made from somebody's footage: the licence is the source's, never "original"
                'license_state' => 'source_licensed',
            ],
        );

        $manifest = ['version' => $version, 'item_id' => $item->id, 'generated_at' => now()->toIso8601String()] + $details
            + ['video' => ['path' => $path, 'sha256' => $sha, 'bytes' => $bytes] + $info];
        $storage->put($this->manifestPath($item, $version), json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        return $manifest;
    }
}
