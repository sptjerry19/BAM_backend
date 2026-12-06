<?php

use App\Models\Member;
use App\Models\Promotion;
use Illuminate\Support\Facades\DB;

require dirname(__DIR__).'/g0/fixture.php';
Promotion::firstOrCreate(['code' => 'G2-FIXTURE'], ['type' => 'fixed', 'value' => 20000, 'min_subtotal' => 0, 'allow_points' => true, 'active' => true, 'starts_at' => '2026-01-01', 'ends_at' => '2030-01-01']);
$member = Member::where('email', 'member@g0.example.test')->firstOrFail();
DB::table('point_wallets')->insertOrIgnore(['member_id' => $member->id, 'balance' => 1000, 'reserved' => 0, 'created_at' => now(), 'updated_at' => now()]);
echo "G2 fixture ready: synthetic voucher and independent point wallet.\n";
