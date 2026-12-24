<?php

namespace App\Console\Commands\ContentStudio;

use App\Services\ContentStudio\Publishing\PublicationSync;
use Illuminate\Console\Command;

class SyncPublications extends Command
{
    protected $signature = 'content:sync-publications';

    protected $description = 'Read back from TikTok what happened to the posts that were sent';

    public function handle(PublicationSync $sync): int
    {
        $r = $sync->sync();
        $this->info("published: {$r['published']}, failed: {$r['failed']}, unknown: {$r['unknown']}, post ids: {$r['post_ids']}");
        foreach (array_slice($r['errors'], 0, 5) as $error) {
            $this->warn($error);
        }

        return self::SUCCESS;
    }
}
