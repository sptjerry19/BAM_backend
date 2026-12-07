<?php

namespace App\Console\Commands\ContentStudio;

use App\Services\ContentStudio\Analytics\DailyReport;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Throwable;

class ReportContent extends Command
{
    protected $signature = 'content:report {--date= : Plan date YYYY-MM-DD (default: today)}';

    protected $description = 'Write report.json and report.md of a day (delivery 3+3, status, cost, numbers)';

    public function handle(DailyReport $report): int
    {
        $tz = (string) config('content-studio.timezone');
        try {
            $date = $this->option('date') ? CarbonImmutable::parse((string) $this->option('date'), $tz) : CarbonImmutable::now($tz);
        } catch (Throwable) {
            $this->error('--date is not a date.');

            return self::FAILURE;
        }

        $result = $report->write($date);
        $d = $result['report']['delivery'];
        $this->info("created {$d['actual']['originals']}/{$d['target']['originals']}, downloaded {$d['actual']['downloaded_videos']}/{$d['target']['downloaded_videos']} ({$d['status']})");
        $this->line("written to {$result['directory']}");

        return self::SUCCESS;
    }
}
