<?php

namespace App\Console\Commands\ContentStudio;

use App\Services\ContentStudio\Video\SourceLibrary;
use Illuminate\Console\Command;

class PruneReup extends Command
{
    protected $signature = 'content:prune-reup {--dry-run : List what would be deleted}';

    protected $description = 'Delete old source video files that never got publishing rights (records are kept)';

    public function handle(SourceLibrary $library): int
    {
        $ids = $library->prune((bool) $this->option('dry-run'));
        $this->info(($this->option('dry-run') ? 'would delete files of ' : 'deleted files of ').count($ids).' source(s)'.($ids === [] ? '' : ': '.implode(', ', $ids)));

        return self::SUCCESS;
    }
}
