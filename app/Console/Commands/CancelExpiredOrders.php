<?php

namespace App\Console\Commands;

use App\Services\Order\OrderService;
use Illuminate\Console\Command;

class CancelExpiredOrders extends Command
{
    protected $signature = 'orders:cancel-expired';

    protected $description = 'Cancel orders nobody confirmed in time and return their goods to stock';

    public function handle(OrderService $orders): int
    {
        $this->info($orders->cancelExpired().' order(s) cancelled');

        return self::SUCCESS;
    }
}
