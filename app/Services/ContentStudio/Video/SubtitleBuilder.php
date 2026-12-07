<?php

namespace App\Services\ContentStudio\Video;

/**
 * Burned-in Vietnamese subtitles (ASS), placed above TikTok's caption area. A line
 * that is too long for two rows is split into consecutive cues, each shown for a
 * share of the time that matches its share of the text.
 */
final class SubtitleBuilder
{
    /** @param list<array{start: float, end: float, text: string}> $segments */
    public function build(array $segments): string
    {
        $cfg = (array) config('content-studio.video.subtitle');
        $width = (int) config('content-studio.video.width');
        $height = (int) config('content-studio.video.height');

        $head = implode("\n", [
            '[Script Info]',
            'ScriptType: v4.00+',
            "PlayResX: {$width}",
            "PlayResY: {$height}",
            'WrapStyle: 2',
            'ScaledBorderAndShadow: yes',
            '',
            '[V4+ Styles]',
            'Format: Name, Fontname, Fontsize, PrimaryColour, SecondaryColour, OutlineColour, BackColour, Bold, Italic, Underline, StrikeOut, ScaleX, ScaleY, Spacing, Angle, BorderStyle, Outline, Shadow, Alignment, MarginL, MarginR, MarginV, Encoding',
            sprintf('Style: Default,%s,%d,&H00FFFFFF,&H00FFFFFF,&H00101010,&H80000000,-1,0,0,0,100,100,0,0,1,5,1,2,%d,%d,%d,1',
                $cfg['font'], $cfg['size'], $cfg['margin_side'], $cfg['margin_side'], $cfg['margin_bottom']),
            '',
            '[Events]',
            'Format: Layer, Start, End, Style, Name, MarginL, MarginR, MarginV, Effect, Text',
        ]);

        $events = [];
        foreach ($segments as $segment) {
            foreach ($this->cues((float) $segment['start'], (float) $segment['end'], (string) $segment['text']) as $cue) {
                $events[] = sprintf('Dialogue: 0,%s,%s,Default,,0,0,0,,%s', $this->time($cue['start']), $this->time($cue['end']), implode('\\N', $cue['lines']));
            }
        }

        return $head."\n".implode("\n", $events)."\n";
    }

    /** @return list<array{start: float, end: float, lines: list<string>}> */
    public function cues(float $start, float $end, string $text): array
    {
        $cfg = (array) config('content-studio.video.subtitle');
        $lines = $this->wrap($this->clean($text), (int) $cfg['chars_per_line']);
        if ($lines === [] || $end <= $start) {
            return [];
        }

        $groups = array_chunk($lines, max(1, (int) $cfg['max_lines']));
        $total = array_sum(array_map(fn (array $g) => mb_strlen(implode(' ', $g)), $groups));

        $cues = [];
        $at = $start;
        foreach ($groups as $i => $group) {
            $until = $i === array_key_last($groups) ? $end : $at + ($end - $start) * mb_strlen(implode(' ', $group)) / max(1, $total);
            $cues[] = ['start' => $at, 'end' => $until, 'lines' => $group];
            $at = $until;
        }

        return $cues;
    }

    /** ASS reads braces as style commands and backslashes as escapes: text may contain neither. */
    private function clean(string $text): string
    {
        $text = str_replace(['{', '}', '\\'], ['(', ')', '/'], $text);

        return trim(preg_replace('/[\p{Cc}\s]+/u', ' ', $text) ?? '');
    }

    /** @return list<string> */
    private function wrap(string $text, int $width): array
    {
        $lines = [];
        $line = '';
        foreach (preg_split('/ /u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
            while (mb_strlen($word) > $width) { // a URL or the like: cut it rather than overflow
                if ($line !== '') {
                    $lines[] = $line;
                    $line = '';
                }
                $lines[] = mb_substr($word, 0, $width);
                $word = mb_substr($word, $width);
            }
            if ($word === '') {
                continue;
            }
            if ($line !== '' && mb_strlen($line.' '.$word) > $width) {
                $lines[] = $line;
                $line = '';
            }
            $line = $line === '' ? $word : $line.' '.$word;
        }
        if ($line !== '') {
            $lines[] = $line;
        }

        return $lines;
    }

    private function time(float $seconds): string
    {
        $cs = (int) round(max(0, $seconds) * 100);

        return sprintf('%d:%02d:%02d.%02d', intdiv($cs, 360000), intdiv($cs, 6000) % 60, intdiv($cs, 100) % 60, $cs % 100);
    }
}
