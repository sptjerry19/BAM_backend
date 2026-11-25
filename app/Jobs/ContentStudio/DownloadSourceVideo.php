<?php

namespace App\Jobs\ContentStudio;

use App\Enums\ContentStudio\RunStatus;
use App\Models\ContentStudio\ContentPipelineRun;
use App\Models\ContentStudio\ContentSource;
use App\Services\ContentStudio\Pipeline\StepRunner;
use App\Services\ContentStudio\Video\SourceLibrary;
use App\Services\ContentStudio\Video\VideoException;
use Throwable;

/**
 * Fetches one source video into the reup store (queue content-media). A source that
 * cannot be downloaded in a permitted way is a normal result: the reason is recorded.
 */
class DownloadSourceVideo extends ContentStepJob
{
    public function __construct(public readonly string $runId, public readonly int $sourceId)
    {
        parent::__construct();
        $this->timeout = (int) config('content-studio.reup.download_timeout_seconds') + 60;
    }

    protected function route(): void
    {
        $this->onConnection(config('content-studio.queues.media_connection'))->onQueue(config('content-studio.queues.media'));
    }

    /** All tries used up: say so on the source instead of leaving it "queued" for ever. */
    public function failed(?Throwable $e): void
    {
        ContentSource::query()->whereKey($this->sourceId)->where('download_status', 'queued')->update(['download_status' => 'download_failed']);
    }

    public function handle(StepRunner $runner, SourceLibrary $library): void
    {
        $run = ContentPipelineRun::findOrFail($this->runId);
        $source = ContentSource::find($this->sourceId);
        if ($run->status->isFinished()) {
            return;
        }
        if ($source === null) {
            $run->markFinished(RunStatus::Cancelled, 'The source no longer exists.');

            return;
        }

        $outcome = $this->execute($runner, $run, 'download', function () use ($library, $source) {
            try {
                $asset = $library->download($source);
            } catch (VideoException $e) {
                if ($e->retryable) {
                    throw $e;
                }

                return ['verdict' => 'blocked', 'reason' => "{$e->reasonCode}: {$e->getMessage()}"];
            }

            return ['verdict' => 'ok', 'path' => $asset->path, 'sha256' => $asset->checksum_sha256, 'bytes' => $asset->bytes];
        });
        if ($outcome->isCompleted()) {
            $run->fresh()->markFinished(RunStatus::Succeeded);
        }
    }
}
