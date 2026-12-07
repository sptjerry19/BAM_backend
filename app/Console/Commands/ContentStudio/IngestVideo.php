<?php

namespace App\Console\Commands\ContentStudio;

use App\Models\ContentStudio\ContentSource;
use App\Services\ContentStudio\Video\SourceLibrary;
use App\Services\ContentStudio\Video\VideoException;
use Illuminate\Console\Command;

class IngestVideo extends Command
{
    protected $signature = 'content:ingest-video
        {--source-id= : Source the file belongs to}
        {--file= : Path of the video file}
        {--basis= : How you got the file (required), e.g. "sent by the creator, 20/11"}';

    protected $description = 'Store a video file somebody gave us, with its provenance. Grants no publishing right.';

    public function handle(SourceLibrary $library): int
    {
        $source = ContentSource::find((int) $this->option('source-id'));
        if ($source === null) {
            $this->error('Pass --source-id=<existing source>.');

            return self::FAILURE;
        }

        try {
            $asset = $library->ingest($source, (string) $this->option('file'), (string) $this->option('basis'));
        } catch (VideoException $e) {
            $this->error("{$e->reasonCode}: {$e->getMessage()}");

            return self::FAILURE;
        }

        $this->info(sprintf('Stored for source %d: %s (%.1fs, %dx%d, sha256 %s)', $source->id, $asset->path, $asset->duration_ms / 1000, $asset->width, $asset->height, substr($asset->checksum_sha256, 0, 12)));
        $this->line("Rights: {$source->refresh()->rights_status->value}. It cannot be used until the rights are recorded with evidence.");

        return self::SUCCESS;
    }
}
