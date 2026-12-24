<?php

namespace App\Http\Controllers\Api\ContentStudio;

use App\Enums\ContentStudio\PublicationStatus;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\ContentStudio\ContentPublication;
use App\Services\ContentStudio\Publishing\PublicationMedia;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * The one public door to media: TikTok pulls the files of a post being sent. The
 * route requires a signature, and the file is served only while that post is in flight.
 */
class PublicationMediaController extends Controller
{
    public function __invoke(ContentPublication $publication, string $file, PublicationMedia $media): Response
    {
        $inFlight = in_array($publication->status, [PublicationStatus::Sending, PublicationStatus::Processing, PublicationStatus::Unknown], true);
        $found = $inFlight ? $media->locate($publication, $file) : null;
        if ($found === null) {
            return ApiResponse::error('Not found.', 404);
        }
        $disk = Storage::disk($found['disk']);

        return response()->stream(function () use ($disk, $found) {
            $stream = $disk->readStream($found['path']);
            fpassthru($stream);
            fclose($stream);
        }, 200, [
            'Content-Type' => $found['mime'],
            'Content-Length' => (string) $disk->size($found['path']),
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
