<?php

namespace App\Jobs\Booking;

use App\Models\BookingGroup;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class SendBookingUpdate implements ShouldQueue
{
    use Dispatchable, Queueable;

    public int $tries = 3;
    public int $timeout = 30;

    public function __construct(private readonly int $eventId) {}

    public function backoff(): array
    {
        return [30, 120];
    }

    public function handle(): void
    {
        DB::transaction(function () {
            $event=DB::table('booking_events')->where('id',$this->eventId)->lockForUpdate()->first();
            if (!$event?->group_id||$event->sent_at) return;
            $group=BookingGroup::findOrFail($event->group_id);
            $email=$group->bookings()->value('customer_email');
            $snapshot=json_decode($event->snapshot,true);
            if ($email) {
                Mail::raw(__('booking.mail_body',['id'=>$group->id,'date'=>$snapshot['booking_date'],'status'=>__('booking.action_'.$event->action)]),
                    fn ($message)=>$message->to($email)->subject(__('booking.mail_subject')));
            }
            DB::table('booking_events')->where('id',$event->id)->update(['sent_at'=>now()]);
        });
    }
}
