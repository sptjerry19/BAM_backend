<?php

namespace App\Console\Commands\ContentStudio;

use App\Models\ContentStudio\ContentSource;
use App\Services\ContentStudio\Pipeline\ContentPipelineStarter;
use App\Services\ContentStudio\Video\VideoException;
use App\Services\ContentStudio\Video\VideoItemFactory;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Throwable;

class MakeVideo extends Command
{
    protected $signature = 'content:make-video
        {--source-id= : A source with a stored file and recorded rights}
        {--date= : Plan date YYYY-MM-DD (default: tomorrow)}
        {--start=0 : Clip start in seconds}
        {--end= : Clip end in seconds (default: end of the video)}
        {--commentary= : JSON file [{"start":0,"end":4,"text":"..."}], our own narration instead of a translation}
        {--mock-ai : Use the built-in mock instead of OpenAI; the item can never be approved}';

    protected $description = 'Plan a 9:16 video post from a source we may use (fills the tutorial slot of a day)';

    public function handle(VideoItemFactory $factory, ContentPipelineStarter $starter): int
    {
        $source = ContentSource::find((int) $this->option('source-id'));
        if ($source === null) {
            $this->error('Pass --source-id=<existing source>.');

            return self::FAILURE;
        }
        $tz = (string) config('content-studio.timezone');
        try {
            $date = $this->option('date') ? CarbonImmutable::parse((string) $this->option('date'), $tz) : CarbonImmutable::now($tz)->addDay();
        } catch (Throwable) {
            $this->error('--date is not a date.');

            return self::FAILURE;
        }
        foreach (['start', 'end'] as $option) {
            if ($this->option($option) !== null && ! is_numeric($this->option($option))) {
                $this->error("--{$option} must be a number of seconds.");

                return self::FAILURE;
            }
        }
        $commentary = [];
        if ($file = $this->option('commentary')) {
            $commentary = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
            if (! is_array($commentary) || $commentary === []) {
                $this->error('--commentary must be a JSON file with a non-empty list of {start, end, text}.');

                return self::FAILURE;
            }
        }

        try {
            $item = $factory->create(
                $source, $date, (float) $this->option('start'), $this->option('end') === null ? null : (float) $this->option('end'),
                $commentary, (bool) $this->option('mock-ai'),
            );
        } catch (VideoException $e) {
            $this->error("{$e->reasonCode}: {$e->getMessage()}");

            return self::FAILURE;
        }

        $this->info("Video item {$item->id} planned for {$date->toDateString()}.");
        $run = $starter->start($item);
        $this->line("pipeline started (run {$run->id}); a content-media and a content-queue worker must be running");

        return self::SUCCESS;
    }
}
