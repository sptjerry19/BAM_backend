<?php

namespace App\Services\Booking;

use App\Models\Booking;
use App\Models\BookingGroup;
use App\Models\Court;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public const SLOT_MINUTES = 30;
    public const TZ = 'Asia/Ho_Chi_Minh';

    public function availability(Court $court, string $date): array
    {
        [$open, $close] = $this->parseOperatingHours($court->hours);
        $bookings = $this->active()->where('court_id', $court->id)->whereDate('booking_date', $date)->get()
            ->map(fn (Booking $row) => ['court_number'=>$row->court_number, 'start_time'=>substr($row->start_time,0,5), 'hours'=>$row->hours, 'status'=>$row->status]);
        foreach ($this->closures($court->id, $date)->get() as $closure) {
            $bookings->push(['court_number'=>$closure->court_number, 'start_time'=>sprintf('%02d:%02d', intdiv($closure->start_minute,60), $closure->start_minute%60), 'hours'=>($closure->end_minute-$closure->start_minute)/60, 'status'=>'confirmed']);
        }
        return [
            'date'=>$date, 'status'=>$court->status, 'price'=>(int)$court->price, 'court_count'=>max(1,(int)$court->courts),
            'hours_label'=>$court->hours,'open_minutes'=>$open,'close_minutes'=>$close,'slot_minutes'=>self::SLOT_MINUTES,
            'grid_start_minutes'=>300,'grid_end_minutes'=>1440,'min_hours'=>$this->minHoursForDate($date),'bookings'=>$bookings,
        ];
    }

    public function create(array $data, ?int $forMember = null): array
    {
        return DB::transaction(function () use ($data, $forMember) {
            // Serialize booking writes even when the requested day has zero existing rows.
            $court = Court::whereKey($data['court_id'])->lockForUpdate()->firstOrFail();
            $actor = auth('api')->user();
            $member = $forMember ?? $actor?->member_id;
            $fingerprint = hash('sha256', json_encode([$actor?->id,$member,$data], JSON_THROW_ON_ERROR));
            if (!empty($data['request_key'])) {
                $previous = BookingGroup::where('request_key',$data['request_key'])->lockForUpdate()->first();
                if ($previous) {
                    abort_unless(hash_equals($previous->fingerprint,$fingerprint),409);
                    return $this->resource($previous);
                }
            }
            $pending = $data['payment_method'] !== 'venue';
            $group = BookingGroup::create([
                'id'=>(string)Str::uuid(),'court_id'=>$court->id,'member_id'=>$member,'booking_date'=>$data['booking_date'],
                'status'=>$pending?'pending':'confirmed','payment_status'=>$pending?'awaiting_payment':'venue_due',
                'hold_expires_at'=>$pending?now()->addMinutes(15):null,'total_price'=>0,
                'request_key'=>$data['request_key']??null,'fingerprint'=>$fingerprint,
            ]);
            $this->replaceSlots($group,$court,$data);
            app(BookingManagement::class)->event($group,'created',$data['reason']??null);
            return $this->resource($group->fresh());
        },3);
    }

    public function replaceSlots(BookingGroup $group, Court $court, array $data): void
    {
        $intervals = [];
        foreach ($data['slots'] as $index=>$slot) {
            $number = (int)$slot['court_number'];
            [$start,$end] = $this->interval($court,$number,$data['booking_date'],$slot['start_time'],(float)$slot['hours']);
            if ($slot['hours'] < $this->minHoursForDate($data['booking_date'])) {
                $this->fail('slot','slots.'.$index);
            }
            foreach ($intervals[$number]??[] as [$a,$b]) {
                if ($start<$b && $end>$a) $this->fail('slot','slots.'.$index);
            }
            if ($this->overlaps($court->id,$number,$data['booking_date'],$start,$end,$group->id)) {
                $this->fail('overlap','slots.'.$index);
            }
            $intervals[$number][] = [$start,$end];
        }
        $total = array_sum(array_map(fn ($slot)=>(int)round($court->price*$slot['hours']),$data['slots']));
        if (isset($data['expected_total']) && (int)$data['expected_total']!==$total) {
            throw ValidationException::withMessages(['expected_total'=>[__('booking.reprice',['total'=>$total])]]);
        }
        $group->bookings()->delete();
        foreach ($data['slots'] as $slot) {
            $group->bookings()->create([
                'court_id'=>$court->id,'member_id'=>$group->member_id,'court_number'=>$slot['court_number'],
                'booking_date'=>$data['booking_date'],'start_time'=>$slot['start_time'],'hours'=>$slot['hours'],
                'total_price'=>(int)round($court->price*$slot['hours']),'status'=>$group->status,
                ...collect($data)->only(['customer_name','customer_phone','customer_email','payment_method','note'])->all(),
            ]);
        }
        $group->update(['booking_date'=>$data['booking_date'],'total_price'=>$total]);
        $group->unsetRelation('bookings');
    }

    public function interval(Court $court, int $number, string $date, string $time, float $hours): array
    {
        [$hour,$minute] = array_map('intval',explode(':',$time));
        $start = $hour*60+$minute;
        $length = $hours*60;
        $end = $start+(int)$length;
        [$open,$close]=$this->parseOperatingHours($court->hours);
        if ($court->status==='closed'||$number<1||$number>max(1,(int)$court->courts)||$hours<=0
            ||$start%30||fmod($length,30)!==0.0||$start<$open||$end>$close
            ||Carbon::parse($date.' '.$time,self::TZ)->lte(now(self::TZ))) {
            $this->fail('slot');
        }
        return [$start,$end];
    }

    public function resource(BookingGroup $group): array
    {
        $group->loadMissing('bookings','court');
        $data=$group->toArray();
        if ($group->status==='pending' && ! $group->hold_expires_at?->isFuture()) $data['status']='expired';
        return $data+[
            'slots'=>$group->bookings->map(fn ($row)=>['court_number'=>$row->court_number,'start_time'=>substr($row->start_time,0,5),'hours'=>$row->hours,'total_price'=>$row->total_price])->values()->all(),
            'court_numbers'=>$group->bookings->pluck('court_number')->all(),
            'payment_method'=>$group->bookings->first()?->payment_method,
        ];
    }

    public function overlaps(int $court, int $number, string $date, int $start, int $end, ?string $exclude=null): bool
    {
        if ($this->closures($court,$date)->where('court_number',$number)->where('start_minute','<',$end)->where('end_minute','>',$start)->exists()) return true;
        $rows=$this->active()->where('court_id',$court)->where('court_number',$number)->whereDate('booking_date',$date)
            ->when($exclude,fn ($q)=>$q->where(fn ($q)=>$q->whereNull('group_id')->orWhere('group_id','!=',$exclude)))->lockForUpdate()->get();
        foreach ($rows as $row) {
            [$h,$m]=array_map('intval',explode(':',$row->start_time));
            $from=$h*60+$m;
            if ($start<$from+$row->hours*60 && $end>$from) return true;
        }
        return false;
    }

    public function closures(int $courtId,string $date)
    {
        return DB::table('court_closures')->where('court_id',$courtId)->where('booking_date',$date)->whereNull('lifted_at');
    }

    private function active()
    {
        return Booking::where(fn ($q)=>$q->where('status','confirmed')->orWhere(fn ($q)=>$q->where('status','pending')
            ->whereExists(DB::table('booking_groups')->whereColumn('booking_groups.id','bookings.group_id')->where('hold_expires_at','>',now()))));
    }

    public function parseOperatingHours(?string $hours): array
    {
        if ($hours && preg_match('/(\d{1,2}):(\d{2})\s*[-–]\s*(\d{1,2}):(\d{2})/u',$hours,$m)) {
            $open=(int)$m[1]*60+(int)$m[2];
            $close=(int)$m[3]*60+(int)$m[4];
            return [$open,$close>$open?$close:1440];
        }
        return [360,1320];
    }

    public function minHoursForDate(string $date): float
    {
        return Carbon::parse($date,self::TZ)->isWeekend()?2.0:1.0;
    }

    public function fail(string $key,string $field='booking'): never
    {
        throw ValidationException::withMessages([$field=>[__('booking.'.$key)]]);
    }
}
