<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class AuditOrderInventory extends Command
{
    protected $signature = 'orders:inventory-audit';

    protected $description = 'Read-only reconciliation of physical and reserved stock against baselines and ledgers';

    public function handle(): int
    {
        $issues = [];
        DB::table('products')->orderBy('id')->chunkById(100, function ($products) use (&$issues) {
            foreach ($products as $p) {
                $baseline = DB::table('inventory_baselines')->where('product_id', $p->id)->first();
                $reserved = (int) DB::table('inventory_ledger')->where('product_id', $p->id)->sum('reserved_delta');
                $sales = -(int) DB::table('inventory_ledger')->where('product_id', $p->id)->sum('stock_delta');
                $adjustment = (int) DB::table('inventory_adjustments')->where('product_id', $p->id)->sum('stock_delta');
                $expected = ($baseline?->stock ?? $p->stock) - $sales + $adjustment;
                if ((int) $p->reserved_stock !== $reserved || (int) $p->stock !== $expected || ($baseline && (int) $p->sold_count !== $baseline->sold_count + $sales)) {
                    $issues[] = ['product_id' => $p->id, 'stock' => (int) $p->stock, 'expected_stock' => $expected, 'reserved' => (int) $p->reserved_stock, 'expected_reserved' => $reserved];
                }
            }
        });
        $this->line(json_encode(['status' => $issues ? 'fail' : 'pass', 'issues' => $issues], JSON_PRETTY_PRINT));

        return $issues ? self::FAILURE : self::SUCCESS;
    }
}
