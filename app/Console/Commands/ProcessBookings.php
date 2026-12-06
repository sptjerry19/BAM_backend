<?php

namespace App\Console\Commands;

use App\Jobs\Booking\SendBookingUpdate;
use App\Services\Booking\BookingManagement;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ProcessBookings extends Command
{
    protected $signature='bookings:process';
    protected $description='Expire booking holds and retry pending booking notices';

    public function handle(BookingManagement $bookings): int
    {
        $this->info('Expired: '.$bookings->expire());
        DB::table('booking_events')->whereNotNull('group_id')->whereNull('sent_at')
            ->where('updated_at','<=',now()->subMinutes(5))->orderBy('id')->limit(100)->get()->each(function ($event) {
                SendBookingUpdate::dispatch($event->id);
                DB::table('booking_events')->where('id',$event->id)->update(['updated_at'=>now()]);
            });
        return self::SUCCESS;
    }
}
