<?php

namespace App\Services\ContentStudio\Video;

use App\Models\ContentStudio\ContentAsset;
use App\Models\ContentStudio\ContentSource;
use App\Services\ContentStudio\Ops\ContentEventLogger;
use App\Services\ContentStudio\Sources\FetchException;
use App\Services\ContentStudio\Sources\SafeHttpFetcher;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * The "reup" store: source videos kept with their provenance. Storing a file grants
 * no right to publish it; a new source is `rights_unverified` until an admin records
 * evidence (RightsGate).
 */
final class SourceLibrary
{
    public const BUCKET = 'reup';

    public const KIND = 'reup_source';

    private const CONTAINERS = ['mov' => 'mp4', 'mp4' => 'mp4', 'matroska' => 'mkv', 'webm' => 'webm'];

    public function __construct(
        private readonly MediaProbe $probe,
        private readonly SafeHttpFetcher $http,
        private readonly ContentEventLogger $events,
    ) {}

    public function disk(): string
    {
        return (string) config('content-studio.storage.disk');
    }

    public function directory(ContentSource $source): string
    {
        return config('content-studio.storage.prefix')."/reup/{$source->id}";
    }

    /** Record a source page. Registering the same URL again returns the existing row. */
    public function register(string $url, ?string $creator = null, ?string $title = null, ?string $caption = null): ContentSource
    {
        $url = trim($url);
        if (preg_match('#^https://[^\s]+$#i', $url) !== 1) {
            throw new VideoException('invalid_url', 'The source URL must be an https address.');
        }

        $existing = ContentSource::query()->where('url_hash', ContentSource::hashUrl($url))->first();
        if ($existing !== null) {
            return $existing;
        }

        $source = ContentSource::create([
            'platform' => $this->platformOf($url), 'bucket' => self::BUCKET, 'canonical_url' => $url,
            'url_hash' => ContentSource::hashUrl($url), 'creator' => $creator, 'title' => $title,
            'original_caption' => $caption, 'observed_at' => now(), 'media_type' => 'video', 'download_status' => 'pending',
        ]);
        $this->events->log('source.registered', 'content_source', $source->id, ['url' => $url]);

        return $source;
    }

    /** The stored video of a source, if there is one. */
    public function asset(ContentSource $source): ?ContentAsset
    {
        return ContentAsset::query()->where('source_id', $source->id)->where('kind', self::KIND)->latest('id')->first();
    }

    /**
     * Fetch the video from the source URL itself. Platform pages are not fetched at
     * all: the reason is recorded and nothing is created.
     *
     * @throws VideoException
     */
    public function download(ContentSource $source): ContentAsset
    {
        if (($existing = $this->asset($source)) !== null) {
            return $existing;
        }

        $host = strtolower((string) parse_url($source->canonical_url, PHP_URL_HOST));
        if ($this->isPlatformHost($host)) {
            throw $this->blocked($source, 'platform_page', "No permitted download method for {$host}. Ask the rights holder for the file and use content:ingest-video.");
        }

        $tmp = $this->tempFile();
        try {
            $this->http->download(
                $source->canonical_url, [$host], $tmp, (int) config('content-studio.reup.max_bytes'),
                (int) config('content-studio.reup.download_timeout_seconds'), ['video/', 'application/octet-stream'],
            );

            return $this->store($source, $tmp, 'public_direct_url');
        } catch (FetchException $e) {
            // an outage may pass; anything else is a property of the link
            if ($this->isTemporary($e)) {
                throw new VideoException('download_failed', $e->getMessage(), retryable: true, previous: $e);
            }
            throw $this->blocked($source, $e->reason, $e->getMessage());
        } finally {
            @unlink($tmp);
        }
    }

    /**
     * Store a file somebody handed over. `basis` says why we have it ("sent by the
     * creator on Zalo, 20/11"): it is part of the provenance and may not be empty.
     *
     * @throws VideoException
     */
    public function ingest(ContentSource $source, string $localPath, string $basis): ContentAsset
    {
        if (trim($basis) === '') {
            throw new VideoException('basis_required', 'Say how the file was obtained.');
        }
        if (! is_file($localPath)) {
            throw new VideoException('file_missing', "No such file: {$localPath}");
        }

        return $this->store($source, $localPath, mb_substr(trim($basis), 0, 100));
    }

    /** Copy the stored video of a source into a local working file. */
    public function copyTo(ContentAsset $asset, string $destination): void
    {
        $in = Storage::disk($asset->storage_disk)->readStream($asset->path);
        if (! is_resource($in)) {
            throw new VideoException('source_missing', "The stored source file {$asset->path} cannot be read.");
        }
        $out = fopen($destination, 'wb');
        stream_copy_to_stream($in, $out);
        fclose($out);
        fclose($in);

        if (hash_file('sha256', $destination) !== $asset->checksum_sha256) {
            throw new VideoException('source_changed', 'The stored source file no longer matches its checksum.');
        }
    }

    private function isTemporary(FetchException $e): bool
    {
        if (in_array($e->reason, ['network', 'transport', 'dns'], true)) {
            return true;
        }

        return $e->reason === 'http_status' && preg_match('/^HTTP (408|425|429|5\d\d)$/', $e->getMessage()) === 1;
    }

    /**
     * Delete files of sources that never got publishing rights and are past retention:
     * no rights evidence was ever recorded and no item was made from them.
     * Provenance and the database rows stay.
     *
     * @return list<int> source ids
     */
    public function prune(bool $dryRun = false): array
    {
        $before = now()->subDays((int) config('content-studio.reup.retention_days'));
        $pruned = [];

        $assets = ContentAsset::query()->where('kind', self::KIND)->where('created_at', '<', $before)->with('source')->get();
        foreach ($assets as $asset) {
            $source = $asset->source;
            if ($source === null || $source->rights_status->allowsPublishing() || $source->license_evidence_json !== null
                || $source->items()->wherePivot('usage', 'asset')->exists()) {
                continue;
            }
            $pruned[] = $source->id;
            if ($dryRun) {
                continue;
            }
            Storage::disk($asset->storage_disk)->delete($asset->path);
            $source->update(['download_status' => 'pruned']);
            $this->events->log('source.pruned', 'content_source', $source->id, ['path' => $asset->path, 'sha256' => $asset->checksum_sha256]);
            $asset->delete();
        }

        return $pruned;
    }

    private function store(ContentSource $source, string $localPath, string $basis): ContentAsset
    {
        $bytes = (int) filesize($localPath);
        $maxBytes = (int) config('content-studio.reup.max_bytes');
        if ($bytes <= 0 || $bytes > $maxBytes) {
            throw $this->blocked($source, 'size', "The file has {$bytes} bytes; allowed: 1 to {$maxBytes}.");
        }

        try {
            $info = $this->probe->probe($localPath);
        } catch (VideoException $e) {
            if ($e->retryable) {
                throw $e;
            }
            throw $this->blocked($source, $e->reasonCode, $e->getMessage());
        }
        $maxDuration = (int) config('content-studio.reup.max_duration_seconds');
        if ($info['duration'] > $maxDuration) {
            throw $this->blocked($source, 'too_long', "The video lasts {$info['duration']}s; allowed: {$maxDuration}s.");
        }
        $extension = null;
        foreach (self::CONTAINERS as $needle => $ext) {
            if (str_contains($info['container'], $needle)) {
                $extension = $ext;
                break;
            }
        }
        if ($extension === null) {
            throw $this->blocked($source, 'container', "Unsupported container: {$info['container']}");
        }

        $sha = hash_file('sha256', $localPath);

        // refusals are returned, not thrown, inside the transaction: a throw would roll back their record
        $stored = DB::transaction(function () use ($source, $localPath, $basis, $info, $extension, $sha, $bytes) {
            $locked = ContentSource::query()->whereKey($source->id)->lockForUpdate()->firstOrFail();
            $same = ContentAsset::query()->where('kind', self::KIND)->where('checksum_sha256', $sha)->first();
            if ($same !== null) {
                return $same->source_id === $source->id
                    ? $same
                    : ['duplicate_file', "The same file is already stored for source {$same->source_id}."];
            }
            $previous = ContentAsset::query()->where('source_id', $source->id)->where('kind', self::KIND)->get();
            if ($previous->isNotEmpty() && $locked->rights_status->allowsPublishing()) {
                // the evidence was recorded for the file that is there now
                return ['has_licensed_file', 'This source already has a file with recorded rights. Withdraw the rights before replacing it.'];
            }

            $path = $this->directory($source)."/source.{$extension}";
            $stream = fopen($localPath, 'rb');
            $written = Storage::disk($this->disk())->put($path, $stream);
            if (is_resource($stream)) {
                fclose($stream);
            }
            if (! $written) {
                throw new VideoException('storage_failed', 'The source file could not be stored.', retryable: true);
            }

            $asset = ContentAsset::create([
                'source_id' => $source->id, 'kind' => self::KIND, 'storage_disk' => $this->disk(), 'path' => $path,
                'checksum_sha256' => $sha, 'mime' => 'video/'.($extension === 'mkv' ? 'x-matroska' : $extension), 'bytes' => $bytes,
                'width' => $info['width'], 'height' => $info['height'], 'duration_ms' => (int) round($info['duration'] * 1000),
            ]);
            foreach ($previous as $old) {
                if ($old->path !== $path) {
                    Storage::disk($old->storage_disk)->delete($old->path);
                }
                $old->delete();
            }
            $source->update(['download_status' => 'downloaded', 'download_basis' => $basis, 'downloaded_at' => now()]);
            $this->writeProvenance($source->refresh(), $asset, $info);
            $this->events->log('source.stored', 'content_source', $source->id, ['sha256' => $sha, 'bytes' => $bytes, 'basis' => $basis]);

            return $asset;
        });

        if (is_array($stored)) {
            [$code, $message] = $stored;
            throw $this->blocked($source, $code, $message);
        }

        return $stored;
    }

    /** @param array<string, mixed> $probe */
    private function writeProvenance(ContentSource $source, ContentAsset $asset, array $probe): void
    {
        Storage::disk($asset->storage_disk)->put($this->directory($source).'/provenance.json', json_encode([
            'source_url' => $source->canonical_url,
            'platform' => $source->platform,
            'creator' => $source->creator,
            'observed_at' => $source->observed_at?->toIso8601String(),
            'downloaded_at' => $source->downloaded_at?->toIso8601String(),
            'trend_evidence' => $source->trend_evidence_json,
            'path' => $asset->path,
            'sha256' => $asset->checksum_sha256,
            'bytes' => $asset->bytes,
            'download_basis' => $source->download_basis,
            // the state when the file arrived; the database holds the current rights
            'rights_status' => $source->rights_status->value,
            'rights_evidence' => $source->license_evidence_json,
            'original_caption' => $source->original_caption,
            'probe' => $probe,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
    }

    /** Record why a source has no usable file; never creates an empty one. */
    private function blocked(ContentSource $source, string $code, string $message): VideoException
    {
        // a good file that is already stored stays good
        if ($this->asset($source) === null) {
            $source->update(['download_status' => 'download_blocked']);
        }
        $this->events->log('source.download_blocked', 'content_source', $source->id, ['code' => $code, 'reason' => $message]);

        return new VideoException($code, $message);
    }

    private function isPlatformHost(string $host): bool
    {
        foreach ((array) config('content-studio.reup.platform_hosts') as $platform) {
            if ($host === $platform || str_ends_with($host, '.'.$platform)) {
                return true;
            }
        }

        return false;
    }

    private function platformOf(string $url): string
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        foreach (['tiktok' => ['tiktok.com'], 'douyin' => ['douyin.com'], 'youtube' => ['youtube.com', 'youtu.be'], 'bilibili' => ['bilibili.com']] as $name => $domains) {
            foreach ($domains as $domain) {
                if ($host === $domain || str_ends_with($host, '.'.$domain)) {
                    return $name;
                }
            }
        }

        return 'web';
    }

    private function tempFile(): string
    {
        return sys_get_temp_dir().'/content-studio-dl-'.Str::uuid();
    }
}
