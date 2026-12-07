<?php

namespace App\Services\Stats;

use App\Models\BookingGroup;
use App\Models\Court;
use App\Models\Member;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class StatsService
{
    public function dashboard(): array
    {
        $memberSpend = (int) Member::sum('total_cost');
        // Shipping COD does not mean payment has been collected. Historical
        // orders remain unverified until explicitly reconciled.
        $orderRevenue = (int) Order::where('payment_status', 'paid')->sum('total');
        $bookingRevenue = (int) BookingGroup::where('payment_status', 'paid')->sum('total_price');

        return [
            'orderPaymentsReceived' => (int) DB::table('payment_attempts')->whereNotNull('captured_at')->sum('amount'),
            'orderRefundsPaid' => (int) DB::table('payment_refunds')->where('status', 'completed')->sum('amount'),
            'totalRevenue' => $memberSpend + $orderRevenue + $bookingRevenue,
            'activeMembers' => Member::where('status', 'active')->count(),
            'openCourts' => Court::where('status', '!=', 'closed')->count(),
            'totalMatches' => (int) Member::sum('matches'),
            'memberCount' => Member::count(),
            'courtCount' => Court::count(),
            'productCount' => Product::count(),
            'activeMembersList' => Member::where('status', 'active')->take(12)->get(),
            'courtStatuses' => Court::select('id', 'name', 'status')->take(12)->get(),
            'featuredProducts' => Product::where('featured', true)->take(12)->get(),
        ];
    }
}
