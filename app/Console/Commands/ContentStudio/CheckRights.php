<?php

namespace App\Console\Commands\ContentStudio;

use App\Services\ContentStudio\Rights\RightsGate;
use Illuminate\Console\Command;

class CheckRights extends Command
{
    protected $signature = 'content:check-rights';

    protected $description = 'Block unpublished posts whose source permission has expired or no longer covers them';

    public function handle(RightsGate $rights): int
    {
        $ids = $rights->enforce('system');
        $this->info('blocked items: '.count($ids).($ids === [] ? '' : ' ('.implode(', ', $ids).')'));

        return self::SUCCESS;
    }
}
