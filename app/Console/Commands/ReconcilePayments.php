<?php

namespace App\Console\Commands;

use App\Services\Payment\PaymentService;
use Illuminate\Console\Command;

class ReconcilePayments extends Command
{
    protected $signature = 'payments:reconcile';

    protected $description = 'Check unresolved MoMo sandbox payments';

    public function handle(PaymentService $payments): int
    {
        $payments->reconcile();

        return self::SUCCESS;
    }
}
