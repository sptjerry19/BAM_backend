<?php

namespace Tests\Feature\ContentStudio;

use App\Services\ContentStudio\Video\ToolRunner;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class JerryHaiTest extends TestCase
{
    public function test_the_two_local_skills_resolve_and_the_library_is_offline(): void
    {
        $this->mock(ToolRunner::class)->shouldNotReceive('run');
        $this->artisan('content:jerry-hai')->expectsOutputToContain('/jerry-ke-hai + /jerry-net-hai')
            ->expectsOutputToContain('Thu-vien-Jerry.html')->assertSuccessful();

        foreach (['jerry-ke-hai', 'jerry-net-hai'] as $name) {
            $shortcut = base_path(".agents/skills/$name/SKILL.md");
            $this->assertStringContainsString("name: $name", file_get_contents($shortcut));
            $this->assertSame(realpath(resource_path("ai/skills/$name/SKILL.md")),
                realpath(dirname($shortcut)."/../../../resources/ai/skills/$name/SKILL.md"));
        }
        $dir = resource_path('ai/skills/jerry-ke-hai/references');
        $html = file_get_contents($dir.'/Thu-vien-Jerry.html');
        $this->assertStringContainsString('data:text/javascript;base64,', $html);
        $this->assertStringNotContainsString('@samples@', $html);
        $this->assertSame(1, preg_match('~id=samples>([^<]+)</script>~', $html, $match));
        $samples = json_decode($match[1], true, flags: JSON_THROW_ON_ERROR);
        $expected = json_decode(file_get_contents($dir.'/cau-thu.json'), true, flags: JSON_THROW_ON_ERROR);
        $this->assertCount(count($expected), $samples);
        foreach ($expected as $role => $text) {
            $this->assertSame($text, $samples[$role]['text']);
            $this->assertNotEmpty($samples[$role]['mp3']);
        }
    }

    public function test_invalid_inputs_do_not_run_any_scripts(): void
    {
        $this->mock(ToolRunner::class)->shouldNotReceive('run');
        foreach ([['--init' => '../outside'], ['--init' => 'con'], ['--cast' => 'jerry,../ban']] as $params) {
            $this->artisan('content:jerry-hai', $params)->assertExitCode(2);
        }
    }

    public function test_local_cast_and_stage_use_real_skills_and_preserve_existing_work(): void
    {
        $disk = Storage::fake('local');
        $dir = 'private/jerry-hai/thu-01';
        $this->artisan('content:jerry-hai --cast=jerry,ban,sep,giamdoc')->expectsOutputToContain('Hải Đăng')
            ->assertSuccessful();
        $disk->assertMissing($dir);
        $this->artisan('content:jerry-hai --init=thu-01 --cast=khongcovaiday')->assertFailed();
        $disk->assertMissing($dir);
        $this->artisan('content:jerry-hai --init=thu-01 --cast=jerry,ban,sep,giamdoc,danvot')->assertSuccessful();
        $disk->assertExists(["$dir/assets/studio/badminton.js", "$dir/assets/net-hai/rig.js",
            "$dir/fonts/BeVietnamPro-Black.ttf", "$dir/fonts/OFL.txt", "$dir/phan-vai.json"]);
        $voices = $disk->json("$dir/phan-vai.json");
        $this->assertSame('Hải Đăng', $voices['jerry']);
        $this->assertSame('Quốc Tuấn', $voices['ban']);
        $this->assertSame('Ngọc Huyền', $voices['sep']);
        $this->assertSame('Thanh Bình', $voices['giamdoc']);
        $this->assertCount(5, array_unique($voices));
        $this->artisan('content:jerry-hai --init=thu-01 --cast=jerry')->assertFailed();
        $this->assertSame($voices, $disk->json("$dir/phan-vai.json"));
    }
}
