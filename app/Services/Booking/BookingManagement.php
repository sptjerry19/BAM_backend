<?php

namespace App\Services\Booking;

use App\Jobs\Booking\SendBookingUpdate;
use App\Models\BookingGroup;
use App\Models\Court;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BookingManagement
{
    public function __construct(private readonly BookingService $slots) {}

    public function listing(?int $court, ?string $date, int $days, bool $admin)
    {
        $q = BookingGroup::with('court','bookings');
        if (!$admin) {
            $member = auth('api')->user()?->member_id;
            abort_unless($member,403);
            $q->where('member_id',$member);
        }
        $q->when($court,fn ($q)=>$q->where('court_id',$court));
        if ($date) {
            $q->whereBetween('booking_date',[$date,Carbon::parse($date)->addDays($days-1)->toDateString()]);
        }
        return $q->orderByDesc('booking_date')->orderByDesc('created_at')->paginate(30)->through(fn ($group)=>$this->slots->resource($group));
    }

    public function detail(string $id): array
    {
        $group = BookingGroup::findOrFail($id);
        $this->authorize($group);
        return $this->slots->resource($group) + ['events'=>DB::table('booking_events')->where('group_id',$id)->get(['id','actor_id','action','reason','snapshot','created_at'])];
    }

    private function authorize(BookingGroup $group): void
    {
        $user=auth('api')->user();
        abort_unless($user?->isAdmin() || ($group->member_id && $user?->member_id === $group->member_id),404);
    }

    public function change(string $id, string $action, array $data): array
    {
        return DB::transaction(function () use ($id,$action,$data) {
            $courtId=BookingGroup::findOrFail($id)->court_id;
            $court=Court::whereKey($courtId)->lockForUpdate()->firstOrFail();
            $group=BookingGroup::with('bookings')->lockForUpdate()->findOrFail($id);
            $this->authorize($group);
            if (($action==='cancel' && $group->status==='cancelled') || ($action==='collect' && $group->payment_status==='paid')) {
                return $this->slots->resource($group);
            }
            if ($group->revision!== (int)$data['revision']) $this->slots->fail('revision');
            if ($action==='collect') {
                abort_unless(auth('api')->user()?->isAdmin(),403);
                if ($group->status!=='confirmed' || !in_array($group->payment_status,['venue_due','unverified'],true)
                    || (int)$data['expected_total']!==$group->total_price || $group->bookings->first()?->payment_method!=='venue') $this->slots->fail('state');
                $group->payment_status='paid';
            } else {
                $this->ensureChangeable($group);
                if ($action==='cancel') {
                    $group->forceFill(['status'=>'cancelled','payment_status'=>'void','hold_expires_at'=>null]);
                    $group->bookings()->update(['status'=>'cancelled']);
                } else {
                    $contact=$group->bookings->first()->only(['customer_name','customer_phone','customer_email','payment_method','note']);
                    $this->replace($group,$court,$data+$contact);
                }
            }
            $group->revision++;
            $group->save();
            $this->event($group,$action,$data['reason']);
            return $this->slots->resource($group->fresh());
        },3);
    }

    private function replace(BookingGroup $group, Court $court, array $data): void
    {
        $this->slots->replaceSlots($group,$court,$data);
    }

    private function ensureChangeable(BookingGroup $group): void
    {
        $first = $group->bookings->min('start_time');
        if ($group->status!=='confirmed'||$group->payment_status==='paid'||!$first
            ||Carbon::parse($group->booking_date.' '.$first,BookingService::TZ)->lte(now(BookingService::TZ))) {
            $this->slots->fail('state');
        }
    }

    public function calendar(int $court,string $date,int $days): array
    {
        return [
            'bookings'=>$this->listing($court,$date,$days,true),
            'closures'=>DB::table('court_closures')->where('court_id',$court)->whereNull('lifted_at')
                ->whereBetween('booking_date',[$date,Carbon::parse($date)->addDays($days-1)->toDateString()])->orderBy('booking_date')->orderBy('start_minute')->get(),
        ];
    }

    public function close(array $data): object
    {
        return DB::transaction(function () use ($data) {
            $court=Court::whereKey($data['court_id'])->lockForUpdate()->firstOrFail();
            [$start,$end]=$this->slots->interval($court,(int)$data['court_number'],$data['booking_date'],$data['start_time'],(float)$data['hours']);
            if ($this->slots->overlaps($court->id,(int)$data['court_number'],$data['booking_date'],$start,$end)) $this->slots->fail('overlap');
            $id=DB::table('court_closures')->insertGetId([
                ...collect($data)->only(['court_id','court_number','booking_date','reason'])->all(),
                'actor_id'=>auth('api')->id(),'start_minute'=>$start,'end_minute'=>$end,'created_at'=>now(),'updated_at'=>now(),
            ]);
            $this->closureEvent($id,'closure_created',$data['reason']);
            return DB::table('court_closures')->find($id);
        },3);
    }

    public function lift(int $id,string $reason): void
    {
        DB::transaction(function () use ($id,$reason) {
            $closure=DB::table('court_closures')->find($id);
            abort_unless($closure,404);
            Court::whereKey($closure->court_id)->lockForUpdate()->firstOrFail();
            if (DB::table('court_closures')->where('id',$id)->whereNull('lifted_at')->update(['lifted_at'=>now(),'updated_at'=>now()])) {
                $this->closureEvent($id,'closure_lifted',$reason);
            }
        },3);
    }

    public function expire(): int
    {
        $count=0;
        BookingGroup::where('status','pending')->where('hold_expires_at','<=',now())->chunkById(100,function ($rows) use (&$count) {
            foreach ($rows as $row) {
                $count += DB::transaction(function () use ($row) {
                    Court::whereKey($row->court_id)->lockForUpdate()->firstOrFail();
                    $group=BookingGroup::whereKey($row->id)->lockForUpdate()->firstOrFail();
                    if ($group->status!=='pending'||$group->hold_expires_at?->isFuture()) return 0;
                    $group->update(['status'=>'expired','payment_status'=>'void','revision'=>$group->revision+1]);
                    $group->bookings()->update(['status'=>'cancelled']);
                    $this->event($group,'expired');
                    return 1;
                },3);
            }
        });
        return $count;
    }

    public function event(BookingGroup $group,string $action,?string $reason=null): void
    {
        $snapshot=$this->slots->resource($group);
        $id=DB::table('booking_events')->insertGetId([
            'group_id'=>$group->id,'actor_id'=>app()->runningInConsole()&&!app()->runningUnitTests()?null:auth('api')->id(),
            'action'=>$action,'reason'=>$reason,
            'snapshot'=>json_encode(collect($snapshot)->only(['slots','revision','booking_date','total_price','status','payment_status'])),
            'created_at'=>now(),'updated_at'=>now(),
        ]);
        DB::afterCommit(function () use ($id) {
            try { SendBookingUpdate::dispatch($id); }
            catch (\Throwable) { Log::warning('Booking notice queued for retry',['event_id'=>$id]); }
        });
    }

    private function closureEvent(int $id,string $action,string $reason): void
    {
        DB::table('booking_events')->insert([
            'closure_id'=>$id,'actor_id'=>auth('api')->id(),'action'=>$action,'reason'=>$reason,'created_at'=>now(),'updated_at'=>now(),
        ]);
    }
}
