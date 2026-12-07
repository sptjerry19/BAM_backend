<?php

namespace Tests\Feature\Booking;

use App\Models\BookingGroup;
use App\Models\Court;
use App\Models\Member;
use App\Models\User;
use App\Services\Booking\BookingManagement;
use App\Services\Booking\BookingService;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\Concerns\UsesSecurityDatabase;
use Tests\TestCase;

class BookingLifecycleTest extends TestCase
{
    use UsesSecurityDatabase;

    private Court $court;
    private User $member;
    private User $other;
    private User $admin;
    private string $day;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
        $this->day=now(BookingService::TZ)->addDays(3)->toDateString();
        $this->court=Court::create(['name'=>'G4','address'=>'Fixture','district'=>'G4','price'=>100000,'surfaces'=>'Mat','courts'=>2,'hours'=>'06:00–22:00']);
        foreach (['member','other','admin'] as $name) {
            $member=Member::create(['name'=>$name,'email'=>$name.'@g4.test','join_date'=>$this->day]);
            $this->$name=User::create(['name'=>$name,'email'=>$member->email,'member_id'=>$member->id,'password'=>'fixture-password','role'=>$name==='admin'?'admin':'user']);
        }
        $this->actor($this->member);
    }

    private function actor(User $actor): void
    {
        $this->withToken(auth('api')->login($actor));
    }

    private function slot(string $time,int $number=1): array
    {
        return ['court_number'=>$number,'start_time'=>$time,'hours'=>2];
    }

    private function body(array $slots): array
    {
        return ['court_id'=>$this->court->id,'booking_date'=>$this->day,'slots'=>$slots,'customer_name'=>'Fixture','customer_email'=>'fixture@g4.test','customer_phone'=>'0900000000','payment_method'=>'venue','request_key'=>(string)Str::uuid()];
    }

    public function test_group_total_replay_overlaps_and_adjacent_slots(): void
    {
        $bad=$this->body([$this->slot('08:00'),$this->slot('09:30')]);
        $this->postJson('/api/bookings',$bad)->assertUnprocessable();
        $this->assertSame(0,BookingGroup::count());
        $body=$this->body([$this->slot('08:00'),$this->slot('10:00'),$this->slot('08:00',2)]);
        $id=$this->postJson('/api/bookings',$body)->assertCreated()->assertJsonPath('data.total_price',600000)->assertJsonPath('data.payment_status','venue_due')->json('data.id');
        $this->postJson('/api/bookings',$body)->assertCreated()->assertJsonPath('data.id',$id);
        $this->postJson('/api/bookings',$this->body([$this->slot('09:00')]))->assertUnprocessable();
        $this->assertDatabaseCount('bookings',3);
    }

    public function test_owner_only_and_atomic_reschedule_with_revision_and_price(): void
    {
        $id=$this->postJson('/api/bookings',$this->body([$this->slot('08:00')]))->assertCreated()->json('data.id');
        $this->actor($this->other);
        $this->getJson('/api/bookings/'.$id)->assertNotFound();
        $this->postJson('/api/bookings',$this->body([$this->slot('12:00')]))->assertCreated();
        $this->actor($this->member);
        $path='/api/bookings/'.$id;
        $change=['action'=>'reschedule','reason'=>'Fixture','revision'=>1,'booking_date'=>$this->day,'slots'=>[$this->slot('12:00')],'expected_total'=>200000];
        $this->patchJson($path,$change)->assertUnprocessable();
        $this->getJson($path)->assertOk()->assertJsonPath('data.slots.0.start_time','08:00');
        $change['slots']=[$this->slot('14:00')];
        $this->patchJson($path,array_replace($change,['expected_total'=>1]))->assertUnprocessable();
        $this->patchJson($path,$change)->assertOk()->assertJsonPath('data.revision',2);
        $this->patchJson($path,$change)->assertUnprocessable();
        $this->getJson('/api/bookings')->assertOk()->assertJsonCount(1,'data');
    }

    public function test_closed_intervals_block_reservations_and_conflicting_maintenance_is_refused(): void
    {
        $id=$this->postJson('/api/bookings',$this->body([$this->slot('08:00')]))->assertCreated()->json('data.id');
        $this->actor($this->admin);
        $closure=['court_id'=>$this->court->id,'booking_date'=>$this->day,'reason'=>'Floor work']+$this->slot('08:00');
        $this->postJson('/api/admin/court-closures',$closure)->assertUnprocessable();
        $closure['start_time']='10:00';
        $block=$this->postJson('/api/admin/court-closures',$closure)->assertCreated()->json('data.id');
        $this->getJson('/api/admin/bookings?court_id='.$this->court->id.'&booking_date='.$this->day.'&days=7')->assertOk()->assertJsonCount(1,'data.closures');
        $this->postJson('/api/bookings',$this->body([$this->slot('10:00')]))->assertUnprocessable();
        $this->deleteJson('/api/admin/court-closures/'.$block,['reason'=>'Completed'])->assertOk();
        $this->postJson('/api/bookings',$this->body([$this->slot('10:00')]))->assertCreated();
        $this->patchJson('/api/bookings/'.$id,['action'=>'collect','reason'=>'Counted cash','revision'=>1,'expected_total'=>200000])->assertOk()->assertJsonPath('data.payment_status','paid');
        $this->patchJson('/api/bookings/'.$id,['action'=>'cancel','reason'=>'Fixture','revision'=>2])->assertUnprocessable();
    }

    public function test_expired_hold_frees_availability_even_before_scheduler_and_expires_once(): void
    {
        auth('api')->setUser($this->member);
        $hold=app(BookingService::class)->create(array_replace($this->body([$this->slot('08:00')]),['payment_method'=>'hold']));
        $this->postJson('/api/bookings',$this->body([$this->slot('08:00')]))->assertUnprocessable();
        $this->travel(16)->minutes();
        $this->getJson('/api/courts/'.$this->court->id.'/availability?date='.$this->day)->assertOk()->assertJsonCount(0,'data.bookings');
        $this->postJson('/api/bookings',$this->body([$this->slot('08:00')]))->assertCreated();
        $this->assertSame(1,app(BookingManagement::class)->expire());
        $this->assertSame(0,app(BookingManagement::class)->expire());
        $this->assertDatabaseHas('booking_groups',['id'=>$hold['id'],'status'=>'expired']);
    }
}
