<?php

namespace App\Console\Commands\ContentStudio;

use App\Services\ContentStudio\Analytics\Metrics;
use Illuminate\Console\Command;

class SyncMetrics extends Command
{
    protected $signature = 'content:sync-metrics';

    protected $description = 'Collect numbers of published posts and followers from TikTok (needs the extra scopes)';

    public function handle(Metrics $metrics): int
    {
        $r = $metrics->collect();
        if ($r['skipped'] !== null) {
            $this->warn("skipped: {$r['skipped']}");

            return self::SUCCESS;
        }
        $this->info("snapshots: {$r['snapshots']}, followers: ".($r['followers'] ?? 'not collected'));

        return self::SUCCESS;
    }
}
