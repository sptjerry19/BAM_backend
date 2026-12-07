<?php

namespace App\Services\Stats;

use App\Models\Booking;
use App\Models\Court;
use App\Models\Member;
use App\Models\Order;
use App\Models\Product;
use App\Services\Booking\BookingService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class StatsService
{
    public function __construct(private readonly BookingService $bookings) {}

    public function dashboard(array $period = []): array
    {
        $today = CarbonImmutable::now(BookingService::TZ)->startOfDay();
        $from = isset($period['from']) ? CarbonImmutable::parse($period['from'], BookingService::TZ) : $today->startOfMonth();
        $to = isset($period['to']) ? CarbonImmutable::parse($period['to'], BookingService::TZ) : $today;
        abort_if($from->diffInDays($to) > 365, 422, __('messages.stats_period'));
        $start = $from->setTimezone(config('app.timezone'))->toDateTimeString();
        $end = $to->addDay()->setTimezone(config('app.timezone'))->toDateTimeString();
        $between = fn ($query, string $column) => $query->where($column, '>=', $start)->where($column, '<', $end);

        $received = (int) $between(DB::table('payment_attempts'), 'captured_at')->sum('amount');
        $refunds = (int) $between(DB::table('payment_refunds')->where('status', 'completed'), 'updated_at')->sum('amount');
        $venue = (int) $between(DB::table('booking_events as e')
            ->join('booking_groups as g', 'e.group_id', '=', 'g.id')->where('e.action', 'collect'), 'e.created_at')->sum('g.total_price');
        $periodOrders = $between(Order::query(), 'created_at')->where('lifecycle_version', 1)->where('fulfillment_status', '!=', 'cancelled');
        $periodBookings = DB::table('booking_groups')->where('status', 'confirmed')->whereBetween('booking_date', [$from->toDateString(), $to->toDateString()]);

        return [
            'period' => ['from' => $from->toDateString(), 'to' => $to->toDateString(), 'timezone' => BookingService::TZ],
            'orderPaymentsReceived' => $received,
            'orderRefundsPaid' => $refunds,
            'bookingPaymentsReceived' => $venue,
            'totalRevenue' => $received + $venue - $refunds,
            'orderValue' => (int) (clone $periodOrders)->sum('total'),
            'outstandingOrders' => (int) $periodOrders->whereIn('payment_status', ['cod_due', 'awaiting_payment'])->sum('total'),
            'outstandingBookings' => (int) $periodBookings->where('payment_status', 'venue_due')->sum('total_price'),
            'activeMembers' => Member::where('status', 'active')->count(),
            'openCourts' => Court::where('status', '!=', 'closed')->count(),
            'totalMatches' => DB::table('competitive_matches')->where('status', 'approved')->count(),
            'memberCount' => Member::count(),
            'courtCount' => Court::count(),
            'productCount' => Product::count(),
            'activeMembersList' => Member::where('status', 'active')->take(12)->get(),
            'courtStatuses' => $this->occupancy($from, $to),
            'featuredProducts' => Product::where('featured', true)->take(12)->get(),
        ];
    }

    private function occupancy(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $courts = Court::select('id', 'name', 'status', 'hours', 'courts')->orderBy('id')->take(12)->get();
        $start = $from->toDateString();
        $end = $to->toDateString();
        $closures = DB::table('court_closures')->whereIn('court_id', $courts->modelKeys())
            ->whereNull('lifted_at')->whereBetween('booking_date', [$start, $end])->get()->groupBy('court_id');
        $booked = Booking::query()->join('booking_groups as g', 'g.id', '=', 'bookings.group_id')
            ->whereIn('bookings.court_id', $courts->modelKeys())->where('g.status', 'confirmed')
            ->whereBetween('g.booking_date', [$start, $end])
            ->get(['bookings.court_id', 'bookings.court_number', 'g.booking_date as service_date', 'bookings.start_time', 'bookings.hours'])->groupBy('court_id');

        return $courts->map(function (Court $court) use ($from, $to, $closures, $booked) {
            [$open, $close] = $this->bookings->parseOperatingHours($court->hours);
            $capacity = $court->status === 'closed' ? 0 : max(0, $close - $open) * $court->courts * ($from->diffInDays($to, true) + 1);
            $groups = static fn ($rows, $date) => $rows->groupBy(fn ($row) => $row->{$date}.':'.$row->court_number);
            $closed = $groups($closures->get($court->id, collect()), 'booking_date');
            $occupied = $groups($booked->get($court->id, collect()), 'service_date');
            $blocked = $closed->map(fn ($rows) => $this->minutes($rows->map(fn ($row) => [$row->start_minute, $row->end_minute])->all(), $open, $close))->sum();
            $used = $occupied->map(function ($rows, $key) use ($closed, $open, $close) {
                $slots = $rows->map(function ($row) {
                    [$hour, $minute] = explode(':', $row->start_time);
                    $start = (int) $hour * 60 + (int) $minute;
                    return [$start, $start + (int) round($row->hours * 60)];
                })->all();
                $blocked = $closed->get($key, collect())->map(fn ($row) => [$row->start_minute, $row->end_minute])->all();
                return $this->minutes(array_merge($slots, $blocked), $open, $close) - $this->minutes($blocked, $open, $close);
            })->sum();
            $capacity = max(0, $capacity - $blocked);

            return $court->only(['id', 'name', 'status']) + [
                'open_minutes' => (int) $capacity, 'booked_minutes' => $capacity ? (int) $used : 0,
                'occupancy' => $capacity ? round($used * 100 / $capacity, 1) : null,
            ];
        })->all();
    }

    private function minutes(array $slots, int $open, int $close): int
    {
        usort($slots, fn ($a, $b) => $a[0] <=> $b[0]);
        $total = 0;
        $end = $open;
        foreach ($slots as [$start, $finish]) {
            $finish = min($finish, $close);
            $total += max(0, $finish - max($end, $start));
            $end = max($end, $finish);
        }

        return $total;
    }
}
