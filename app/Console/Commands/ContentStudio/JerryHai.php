<?php

namespace App\Console\Commands\ContentStudio;

use App\Services\ContentStudio\Video\ToolRunner;
use App\Services\ContentStudio\Video\VideoException;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class JerryHai extends Command
{
    protected $signature = 'content:jerry-hai
        {--init= : Tạo thư mục cho một tập mới, ví dụ tap-01}
        {--cast= : Danh sách mã vai, ví dụ jerry,ban,sep,danvot}';

    protected $description = 'Mở kho Jerry Kể Hài và Nét Hài, xem phân vai hoặc chuẩn bị tập ngoại tuyến';

    public function handle(ToolRunner $tools): int
    {
        $skills = resource_path('ai/skills');
        $base = $skills.'/jerry-ke-hai';
        $library = $base.'/references/Thu-vien-Jerry.html';
        foreach ([$library, $base.'/SKILL.md', $base.'/scripts/phan_vai.py', $base.'/scripts/studio.py',
            $skills.'/jerry-net-hai/SKILL.md', $skills.'/jerry-net-hai/assets/net-hai/rig.js',
            $skills.'/jerry-whatif/assets/kit/fonts/BeVietnamPro-Black.ttf'] as $file) {
            if (! is_file($file)) {
                $this->error("Thiếu tài nguyên $file");

                return self::FAILURE;
            }
        }

        $this->info('/jerry-ke-hai + /jerry-net-hai');
        $this->line($library);
        $this->line($base.'/references/danh-muc.md');
        $name = $this->option('init');
        $cast = $this->option('cast');
        if ($name === null && $cast === null) {
            $this->line('php artisan content:jerry-hai --init=tap-01 --cast=jerry,ban,sep,danvot');

            return self::SUCCESS;
        }
        if ($name !== null && (! preg_match('/\A[a-z0-9][a-z0-9_-]{0,63}\z/', $name)
            || preg_match('/\A(con|prn|aux|nul|com\d|lpt\d)\z/', $name))) {
            $this->error('Tên tập dùng 1–64 ký tự a-z, 0-9, gạch dưới hoặc gạch nối, bắt đầu bằng chữ hoặc số.');

            return self::INVALID;
        }
        if ($cast !== null && (strlen($cast) > 1024 || ! preg_match('/\A[a-z0-9_-]+(?:,[a-z0-9_-]+)*\z/', $cast))) {
            $this->error('Nhập các mã vai cách nhau bằng dấu phẩy.');

            return self::INVALID;
        }

        $python = (string) config('content-studio.video.python');
        if (PHP_OS_FAMILY === 'Windows' && $python === 'python3') {
            $python = 'python';
        }
        $args = [$python, '-X', 'utf8', '-B'];
        if ($name === null) {
            $args[] = $base.'/scripts/phan_vai.py';
        } else {
            $out = Storage::disk('local')->path('private/jerry-hai/'.$name);
            array_push($args, $base.'/scripts/studio.py', '--new', $out);
        }
        if ($cast !== null) {
            $args[] = '--roles='.$cast;
        }

        try {
            $result = $tools->run($args, 30, base_path());
        } catch (VideoException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        if ($name === null) {
            $this->line(trim($result));
        } else {
            $this->info("Đã tạo tập $out");
            if ($cast !== null) {
                $this->line($out.'/phan-vai.json');
            }
        }

        return self::SUCCESS;
    }
}
