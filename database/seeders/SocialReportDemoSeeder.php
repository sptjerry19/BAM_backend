<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SocialReportDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment('local') || config('database.connections.mysql.host') !== 'mysql' || config('database.connections.mysql.database') !== 'jbam') {
            throw new RuntimeException('Demo reports are restricted to the local JBAM Docker database.');
        }

        $users = DB::table('users')->orderBy('id')->pluck('id');
        $posts = DB::table('posts')->orderBy('id')->pluck('id');
        $comments = DB::table('comments')->orderBy('id')->pluck('id');

        if ($users->count() < 2 || $posts->isEmpty() || $comments->isEmpty()) {
            throw new RuntimeException('Seed local social fixtures first.');
        }

        $samples = [
            ['user', $users[1], 'pending', 'Tài khoản có dấu hiệu mạo danh (tình huống giả lập).'],
            ['post', $posts[0], 'pending', 'Nội dung quảng cáo không phù hợp (tình huống giả lập).'],
            ['comment', $comments[0], 'pending', 'Bình luận có lời lẽ thiếu lịch sự (tình huống giả lập).'],
            ['post', $posts->last(), 'reviewed', 'Bài đăng có nội dung cần kiểm tra (tình huống giả lập).'],
            ['comment', $comments->last(), 'dismissed', 'Báo cáo không đủ căn cứ (tình huống giả lập).'],
            ['user', $users->last(), 'reviewed', 'Yêu cầu xem xét thông tin hồ sơ (tình huống giả lập).'],
        ];

        DB::transaction(function () use ($samples, $users) {
            foreach ($samples as $index => [$type, $subject, $status, $reason]) {
                $key = '[DEMO UI ' . ($index + 1) . '] ' . $reason;
                if (DB::table('reports')->where('reason', $key)->exists()) {
                    continue;
                }
                $date = now()->subHours($index * 3);
                DB::table('reports')->insert([
                    'user_id' => $users[0],
                    'subject_type' => $type,
                    'subject_id' => $subject,
                    'reason' => $key,
                    'status' => $status,
                    'created_at' => $date,
                    'updated_at' => $date,
                ]);
            }
        });
    }
}