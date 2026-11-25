<?php

namespace App\Console\Commands\ContentStudio;

use App\Jobs\ContentStudio\DownloadSourceVideo;
use App\Models\ContentStudio\ContentPipelineRun;
use App\Models\ContentStudio\ContentSource;
use App\Services\ContentStudio\Pipeline\StepDispatcher;
use App\Services\ContentStudio\Video\SourceLibrary;
use Illuminate\Console\Command;

/**
 * Despite the name from the plan, nothing is searched for on any platform: there is
 * no permitted way to do that here. It fetches the sources that were recorded and are
 * still waiting for their file.
 */
class DiscoverVideos extends Command
{
    protected $signature = 'content:discover-videos {--limit= : Most downloads in this run} {--source-id= : Queue this source again, even after it was blocked or failed} {--dry-run : List them, start nothing}';

    /** A download that ran out of tries (an outage) is offered again after this long. */
    private const RETRY_FAILED_AFTER_HOURS = 12;

    protected $description = 'Queue the download of recorded source videos that have no file yet';

    public function handle(StepDispatcher $dispatcher): int
    {
        $limit = (int) ($this->option('limit') ?? config('content-studio.reup.sources_per_run'));
        $query = ContentSource::query()->where('bucket', SourceLibrary::BUCKET);
        if ($id = $this->option('source-id')) {
            $query->whereKey((int) $id)->where('download_status', '!=', 'downloaded');
        } else {
            $query->where(fn ($q) => $q->where('download_status', 'pending')->orWhere(fn ($failed) => $failed
                ->where('download_status', 'download_failed')->where('updated_at', '<=', now()->subHours(self::RETRY_FAILED_AFTER_HOURS))));
        }
        $sources = $query->orderBy('id')->limit(max(0, $limit))->get();

        foreach ($sources as $source) {
            $this->line("source {$source->id} ({$source->platform}) {$source->canonical_url}");
            if ($this->option('dry-run')) {
                continue;
            }
            // marked first, so a second run does not queue the same download again
            $source->update(['download_status' => 'queued']);
            $run = ContentPipelineRun::start(null, 'reup');
            $dispatcher->dispatch($run, DownloadSourceVideo::class, [$run->id, $source->id]);
        }

        $this->info(($this->option('dry-run') ? 'waiting: ' : 'queued: ').$sources->count());

        return self::SUCCESS;
    }
}
