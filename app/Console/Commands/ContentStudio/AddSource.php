<?php

namespace App\Console\Commands\ContentStudio;

use App\Services\ContentStudio\Video\SourceLibrary;
use App\Services\ContentStudio\Video\VideoException;
use Illuminate\Console\Command;

class AddSource extends Command
{
    protected $signature = 'content:add-source
        {--url= : https page or direct video link}
        {--creator= : who made it}
        {--title= : what it shows}
        {--caption= : the original caption, if you have it}';

    protected $description = 'Record a source video (rights_unverified; downloads nothing)';

    public function handle(SourceLibrary $library): int
    {
        try {
            $source = $library->register((string) $this->option('url'), $this->option('creator'), $this->option('title'), $this->option('caption'));
        } catch (VideoException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info(($source->wasRecentlyCreated ? 'Recorded' : 'Already recorded')." as source {$source->id} ({$source->platform}, {$source->rights_status->value}).");
        $this->line('Next: content:ingest-video for a file you were given, and record the rights in the admin API before using it.');

        return self::SUCCESS;
    }
}
