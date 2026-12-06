<?php

namespace App\Console\Commands;

use App\Jobs\Order\SendOrderNotification;
use App\Services\Order\OrderService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ProcessOrders extends Command
{
    protected $signature = 'orders:process';

    protected $description = 'Expire unconfirmed reservations and recover pending order notifications';

    public function handle(OrderService $orders): int
    {
        $this->info('Expired: '.$orders->expire());
        DB::table('order_notifications')->where('status', 'pending')->where('updated_at', '<=', now()->subMinutes(5))->orderBy('id')->chunkById(100, function ($rows) {
            foreach ($rows as $row) {
                SendOrderNotification::dispatch($row->id);
                DB::table('order_notifications')->where('id', $row->id)->update(['updated_at' => now()]);
            }
        });

        return self::SUCCESS;
    }
}
