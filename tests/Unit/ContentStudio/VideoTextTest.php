<?php

namespace Tests\Unit\ContentStudio;

use App\Services\ContentStudio\Video\SubtitleBuilder;
use App\Services\ContentStudio\Video\VoiceTimeline;
use Tests\TestCase;

class VideoTextTest extends TestCase
{
    public function test_long_text_becomes_consecutive_cues_of_at_most_two_short_lines(): void
    {
        $text = trim(str_repeat('Bước chân về giữa sân sau mỗi cú đánh. ', 4));

        $cues = (new SubtitleBuilder)->cues(2.0, 12.0, $text);

        $this->assertGreaterThan(1, count($cues));
        $this->assertSame(2.0, $cues[0]['start']);
        $this->assertSame(12.0, end($cues)['end']);
        foreach ($cues as $i => $cue) {
            $this->assertLessThanOrEqual(2, count($cue['lines']));
            foreach ($cue['lines'] as $line) {
                $this->assertLessThanOrEqual(28, mb_strlen($line));
            }
            if ($i > 0) {
                $this->assertSame($cues[$i - 1]['end'], $cue['start']);
            }
        }
        $this->assertSame($text, implode(' ', array_merge(...array_column($cues, 'lines'))), 'no word is lost');
    }

    public function test_text_cannot_inject_subtitle_commands(): void
    {
        $ass = (new SubtitleBuilder)->build([['start' => 0, 'end' => 3, 'text' => "{\\pos(0,0)} xin\\Nchào\nbạn"]]);

        $dialogue = substr($ass, strpos($ass, 'Dialogue:'));
        $this->assertStringNotContainsString('{', $dialogue);
        $this->assertStringNotContainsString('\\pos', $dialogue);
        $this->assertStringContainsString('Dialogue: 0,0:00:00.00,0:00:03.00,Default', $dialogue);
    }

    public function test_lines_that_fit_keep_their_times_and_longer_ones_speed_up_a_little(): void
    {
        $placed = (new VoiceTimeline)->place(
            [['start' => 1.0, 'end' => 3.0, 'text' => 'a'], ['start' => 4.0, 'end' => 6.0, 'text' => 'b']],
            [2.0, 2.4], 6.0,
        );

        $this->assertSame([1.0, 4.0], array_column($placed['lines'], 'start'));
        $this->assertSame([1.0, 1.2], array_column($placed['lines'], 'speed'));
        $this->assertSame([[], []], [$placed['late'], $placed['cut']]);
    }

    public function test_lines_never_overlap_and_what_does_not_fit_is_reported(): void
    {
        $placed = (new VoiceTimeline)->place(
            [['start' => 0.0, 'end' => 2.0, 'text' => 'a'], ['start' => 2.0, 'end' => 4.0, 'text' => 'b']],
            [4.0, 3.0], 4.0,
        );

        [$first, $second] = $placed['lines'];
        $this->assertSame(1.25, $first['speed'], 'never faster than the limit');
        $this->assertGreaterThanOrEqual($first['end'], $second['start']);
        $this->assertLessThanOrEqual(4.0, $second['end']);
        $this->assertSame([0, 1], $placed['late']);
        $this->assertSame([1], $placed['cut']);
    }
}
