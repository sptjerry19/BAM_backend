<?php

namespace App\Console\Commands\ContentStudio;

use App\Services\ContentStudio\Publishing\PublicationDispatcher;
use Illuminate\Console\Command;

class DispatchPublications extends Command
{
    protected $signature = 'content:dispatch-ready {--limit=5 : Most posts to send in one run}';

    protected $description = 'Send the queued posts that are due (only posts a person agreed to)';

    public function handle(PublicationDispatcher $dispatcher): int
    {
        $r = $dispatcher->dispatchDue(max(1, (int) $this->option('limit')));
        $this->info("sent: {$r['sent']}, not accepted: {$r['failed']}, missed: {$r['missed']}");
        if ($r['held'] !== null) {
            $this->warn("due posts are held: {$r['held']}");
        }

        return self::SUCCESS;
    }
}
