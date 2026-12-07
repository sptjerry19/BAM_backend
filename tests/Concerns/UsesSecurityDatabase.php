<?php

namespace Tests\Concerns;

use Illuminate\Support\Facades\DB;

trait UsesSecurityDatabase
{
    protected function setUpUsesSecurityDatabase(): void
    {
        config(['database.default' => 'security_test', 'database.connections.security_test' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true,
        ], 'auth.password_reset_frontend_url' => 'http://127.0.0.1:15173']);
        DB::purge('security_test');
        if (DB::connection()->getDatabaseName() !== ':memory:') {
            throw new \RuntimeException('Security tests require disposable SQLite.');
        }
        foreach ([
            '2014_10_12_000000_create_users_table', '2014_10_12_100000_create_password_reset_tokens_table',
            '2024_01_01_000003_create_members_table', '2026_08_03_000004_add_role_and_member_id_to_users_table',
            '2026_12_06_100000_add_auth_version_to_users_table', '2024_01_01_000001_create_courts_table',
            '2024_01_01_000002_create_products_table', '2024_01_01_000007_create_member_equipments_table',
            '2024_01_01_000005_create_orders_table', '2026_08_16_040000_add_checkout_fields_to_orders_table',
            '2024_01_01_000004_create_bookings_table', '2026_08_17_170000_add_slot_and_checkout_fields_to_bookings_table',
            '2026_10_31_100000_create_social_profile_tables',
            '2026_08_03_000005_add_images_to_products_table',
            '2026_08_09_145514_add_column_sold_to_products_table',
            '2026_12_06_200000_create_order_lifecycle',
            '2026_12_06_210000_create_payment_ledger',
            '2026_12_07_100000_create_booking_groups',
            '2026_12_08_100000_create_account_storefront',
            '2026_12_08_110000_create_competitive_matches',
        ] as $migration) {
            (require database_path('migrations/'.$migration.'.php'))->up();
        }
    }
}
