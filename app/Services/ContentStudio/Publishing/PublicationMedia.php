<?php

namespace App\Services\ContentStudio\Publishing;

use App\Models\ContentStudio\ContentItem;
use App\Models\ContentStudio\ContentPublication;
use App\Services\ContentStudio\Render\RenderOutputs;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use RuntimeException;

/**
 * The files TikTok pulls from us. It only accepts public https URLs under a verified
 * prefix, JPEG or WebP for photos: slides are converted once, and every link is
 * signed, expires, and only works while the publication is being sent or processed.
 */
final class PublicationMedia
{
    public const ROUTE = 'content-studio.media';

    private const MAX_PHOTOS = 35;

    public function __construct(private readonly RenderOutputs $renders) {}

    /**
     * Make sure the files exist and name them.
     *
     * @return list<string> e.g. ["01.jpg","02.jpg"] or ["video.mp4"]
     */
    public function prepare(ContentItem $item, int $version): array
    {
        $producer = $this->renders->for($item);
        $manifest = $producer->readManifest($item, $version)
            ?? throw new RuntimeException("Item {$item->id} has no complete render of version {$version}.");

        if ($item->content_type === RenderOutputs::VIDEO) {
            return ['video.mp4'];
        }

        if (count($manifest['slides']) > self::MAX_PHOTOS) {
            throw new RuntimeException('A photo post holds at most '.self::MAX_PHOTOS.' images.');
        }
        $storage = Storage::disk($producer->disk());
        $names = [];
        foreach ($manifest['slides'] as $slide) {
            $name = sprintf('%02d.jpg', $slide['index']);
            $path = $producer->directory($item, $version)."/tiktok/{$name}";
            if (! $storage->exists($path)) {
                $storage->put($path, $this->jpeg((string) $storage->get($slide['path'])));
            }
            $names[] = $name;
        }

        return $names;
    }

    /** @param list<string> $names @return list<string> public signed URLs */
    public function urls(ContentPublication $publication, array $names): array
    {
        $base = rtrim((string) config('content-studio.tiktok.media_base_url'), '/');
        $expires = now()->addMinutes((int) config('content-studio.publish.media_url_ttl_minutes'));

        // signed over the path only, so a TLS proxy in front of us cannot break the signature
        return array_map(fn (string $name) => $base.URL::temporarySignedRoute(
            self::ROUTE, $expires, ['publication' => $publication->id, 'file' => $name], absolute: false,
        ), $names);
    }

    /** @return array{disk: string, path: string, mime: string}|null */
    public function locate(ContentPublication $publication, string $name): ?array
    {
        $item = $publication->item;
        $version = (int) ($publication->options_json['render_version'] ?? 0);
        $producer = $this->renders->for($item);
        $manifest = $producer->readManifest($item, $version);
        if ($manifest === null) {
            return null;
        }

        if ($item->content_type === RenderOutputs::VIDEO) {
            return $name === 'video.mp4' ? ['disk' => $producer->disk(), 'path' => $manifest['video']['path'], 'mime' => 'video/mp4'] : null;
        }
        foreach ($manifest['slides'] as $slide) {
            if ($name === sprintf('%02d.jpg', $slide['index'])) {
                $path = $producer->directory($item, $version)."/tiktok/{$name}";

                return Storage::disk($producer->disk())->exists($path) ? ['disk' => $producer->disk(), 'path' => $path, 'mime' => 'image/jpeg'] : null;
            }
        }

        return null;
    }

    private function jpeg(string $png): string
    {
        $image = @imagecreatefromstring($png);
        if ($image === false) {
            throw new RuntimeException('A slide could not be read as an image.');
        }
        ob_start();
        imagejpeg($image, null, 92);

        return (string) ob_get_clean();
    }
}
