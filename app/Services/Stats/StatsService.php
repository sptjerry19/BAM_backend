<?php

namespace App\Services\Stats;

use App\Models\Booking;
use App\Models\Court;
use App\Models\Member;
use App\Models\News;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Carbon;

class StatsService
{
    public function dashboard(): array
    {
        $memberStatuses = Member::query()
            ->selectRaw('status, COUNT(*) as count, COALESCE(SUM(total_cost), 0) as spend, COALESCE(SUM(matches), 0) as matches')
            ->groupBy('status')->get();
        $orderStatuses = Order::query()
            ->selectRaw('status, COUNT(*) as count, COALESCE(SUM(total), 0) as amount')
            ->groupBy('status')->get();
        $bookingStatuses = Booking::query()
            ->selectRaw('status, COUNT(*) as count, COALESCE(SUM(total_price), 0) as amount')
            ->groupBy('status')->get();
        $courtStatuses = Court::query()->selectRaw('status, COUNT(*) as count')->groupBy('status')->get();
        $categories = Product::query()
            ->selectRaw('category, COUNT(*) as count, SUM(CASE WHEN featured THEN 1 ELSE 0 END) as featured, SUM(CASE WHEN stock <= 5 THEN 1 ELSE 0 END) as low_stock')
            ->groupBy('category')->get();
        $news = News::query()->selectRaw('COUNT(*) as count, COALESCE(SUM(`read`), 0) as views')->first();
        $memberSpend = (int) $memberStatuses->sum('spend');
        $orderRevenue = (int) $orderStatuses->whereIn('status', ['paid', 'shipped'])->sum('amount');
        $bookingRevenue = (int) $bookingStatuses->where('status', 'confirmed')->sum('amount');
        $from = Carbon::today('UTC')->subDays(89);
        $until = Carbon::tomorrow('UTC');
        // Orders and bookings are grouped by creation date, not payment date.
        // Keep date filters sargable; group only rows inside the requested interval.
        $orders = Order::query()->where('created_at', '>=', $from)->where('created_at', '<', $until)
            ->selectRaw("DATE(created_at) as day, COUNT(*) as count, SUM(CASE WHEN status IN ('paid', 'shipped') THEN total ELSE 0 END) as amount")
            ->groupByRaw('DATE(created_at)')->get()->keyBy('day');
        $bookings = Booking::query()->where('created_at', '>=', $from)->where('created_at', '<', $until)
            ->selectRaw("DATE(created_at) as day, COUNT(*) as count, SUM(CASE WHEN status = 'confirmed' THEN total_price ELSE 0 END) as amount")
            ->groupByRaw('DATE(created_at)')->get()->keyBy('day');
        $members = Member::query()->where('join_date', '>=', $from->toDateString())->where('join_date', '<', $until->toDateString())
            ->selectRaw('DATE(join_date) as day, COUNT(*) as count')->groupByRaw('DATE(join_date)')->get()->keyBy('day');
        $daily = [];
        for ($day = $from->copy(); $day->lt($until); $day->addDay()) {
            $date = $day->toDateString();
            $daily[] = [
                'date' => $date,
                'orders' => (int) ($orders->get($date)?->count ?? 0),
                'bookings' => (int) ($bookings->get($date)?->count ?? 0),
                'members' => (int) ($members->get($date)?->count ?? 0),
                'orderValue' => (int) ($orders->get($date)?->amount ?? 0),
                'bookingValue' => (int) ($bookings->get($date)?->amount ?? 0),
            ];
        }
        $group = static fn ($rows, string $field) => $rows->map(static fn ($row) => [
            'key' => $row->{$field},
            'count' => (int) $row->count,
        ])->values()->all();
        return [
            // Preserve the existing dashboard response and revenue definition.
            'totalRevenue' => $memberSpend + $orderRevenue + $bookingRevenue,
            'activeMembers' => (int) $memberStatuses->where('status', 'active')->sum('count'),
            'openCourts' => (int) $courtStatuses->where('status', '!=', 'closed')->sum('count'),
            'totalMatches' => (int) $memberStatuses->sum('matches'),
            'memberCount' => (int) $memberStatuses->sum('count'),
            'courtCount' => (int) $courtStatuses->sum('count'),
            'productCount' => (int) $categories->sum('count'),
            'activeMembersList' => Member::where('status', 'active')->take(12)->get(),
            'courtStatuses' => Court::select('id', 'name', 'status')->take(12)->get(),
            'featuredProducts' => Product::where('featured', true)->take(12)->get(),
            'analytics' => [
                'timezone' => 'UTC',
                'daily' => $daily,
                'orderCount' => (int) $orderStatuses->sum('count'),
                'bookingCount' => (int) $bookingStatuses->sum('count'),
                'newsCount' => (int) ($news?->count ?? 0),
                'newsViews' => (int) ($news?->views ?? 0),
                'featuredCount' => (int) $categories->sum('featured'),
                'lowStockCount' => (int) $categories->sum('low_stock'),
                'revenueBreakdown' => ['memberSpend' => $memberSpend, 'orderRevenue' => $orderRevenue, 'bookingRevenue' => $bookingRevenue],
                'productCategories' => $group($categories, 'category'),
                'courtStatusCounts' => $group($courtStatuses, 'status'),
                'memberStatusCounts' => $group($memberStatuses, 'status'),
                'orderStatusCounts' => $group($orderStatuses, 'status'),
                'bookingStatusCounts' => $group($bookingStatuses, 'status'),
            ],
        ];
    }
}
