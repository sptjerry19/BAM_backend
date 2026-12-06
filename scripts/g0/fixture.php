<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
$runtime = dirname(__DIR__, 2).'/storage/framework/g0';
foreach (['', '/storage/logs', '/storage/framework/cache/data', '/storage/framework/sessions', '/storage/framework/views', '/storage/app/public', '/storage/app/social-private'] as $suffix) {
    if (! is_dir($runtime.$suffix)) {
        mkdir($runtime.$suffix, 0775, true);
    }
}
// No --fresh, no deletion. A rerun inspects/uses the existing synthetic fixture.
$newDatabase = ! file_exists($runtime.'/database.sqlite');
if ($newDatabase) {
    touch($runtime.'/database.sqlite');
}
$app = require __DIR__.'/bootstrap.php';
$skip = '2026_10_08_000001_add_other_to_products_category_enum.php';
$paths = array_values(array_filter(glob(database_path('migrations/*.php')), fn ($path) => basename($path) !== $skip));
$code = \Illuminate\Support\Facades\Artisan::call('migrate', ['--path' => $paths, '--realpath' => true, '--force' => true, '--no-interaction' => true]);
if ($code !== 0) {
    fwrite(STDERR, \Illuminate\Support\Facades\Artisan::output());
    exit($code);
}
\Illuminate\Support\Facades\DB::transaction(function () {
    $now = now();
    foreach (['member' => 'user', 'admin' => 'admin', 'friend' => 'user'] as $name => $role) {
        $member = \App\Models\Member::firstOrCreate(['email' => $name.'@g0.example.test'], [
            'name' => 'G0 '.ucfirst($name), 'phone' => '0900000000', 'join_date' => $now->toDateString(),
            'equipment' => [], 'points' => 0, 'matches' => 0, 'wins' => 0, 'status' => 'active',
        ]);
        $user = \App\Models\User::firstOrCreate(['email' => $member->email], [
            'name' => $member->name, 'password' => 'g0-fixture-password', 'role' => $role, 'member_id' => $member->id,
        ]);
        \Illuminate\Support\Facades\DB::table('user_profiles')->updateOrInsert(['user_id' => $user->id], [
            'bio' => 'Dữ liệu thử nghiệm G0, không phải tài khoản thật.', 'city' => 'TP. Hồ Chí Minh',
            'club' => 'G0 Fixture', 'created_at' => $now, 'updated_at' => $now,
        ]);
    }
    \App\Models\Court::firstOrCreate(['name' => 'Sân kiểm thử G0'], [
        'address' => 'Địa chỉ giả lập', 'district' => 'G0', 'price' => 100000, 'surfaces' => 'Thảm',
        'courts' => 2, 'status' => 'open', 'rating' => 4.5, 'hours' => '06:00–22:00',
        'lat' => 10.7769, 'lng' => 106.7009,
    ]);
    \App\Models\Product::firstOrCreate(['name' => 'Vợt kiểm thử G0'], [
        'brand' => 'G0', 'category' => 'racket', 'price' => 500000, 'stock' => 10,
        'rating' => 4.5, 'description' => 'Sản phẩm giả lập cho smoke test.', 'featured' => true,
    ]);
    $category = \App\Models\Category::firstOrCreate(['name' => 'Kiểm thử G0'], ['image' => '']);
    \App\Models\News::firstOrCreate(['slug' => 'g0-fixture-news'], [
        'user_id' => \App\Models\User::where('role', 'admin')->value('id'), 'category_id' => $category->id,
        'title' => 'Bản tin kiểm thử G0', 'excerpt' => 'Nội dung giả lập, không xuất bản.',
        'content' => '<p>Nội dung dùng để kiểm tra giao diện tin tức.</p>', 'date' => $now->toDateString(), 'read' => 2,
    ]);
});
echo json_encode([
    'fixture' => 'g0', 'database_created' => $newDatabase,
    'database' => 'storage/framework/g0/database.sqlite',
    'migration_exception' => $skip.' (MySQL ENUM only; not validated on SQLite)',
    'accounts' => ['member@g0.example.test', 'admin@g0.example.test', 'friend@g0.example.test'],
    'scope' => 'Synthetic local fixture; not production-equivalent staging.',
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE).PHP_EOL;
