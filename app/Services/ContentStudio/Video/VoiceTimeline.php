<?php

namespace App\Services\ContentStudio\Video;

/**
 * Places each spoken line on the clip. A line starts where the original moment starts
 * and may be sped up a little to end before the next one. It never overlaps another
 * line: when it cannot fit, it is pushed back or cut at the end of the clip, and the
 * problem is reported so a person decides instead of hearing speech drift off the play.
 */
final class VoiceTimeline
{
    /** Delay or overrun below this is not noticeable. */
    private const TOLERANCE = 0.35;

    /**
     * @param  list<array{start: float, end: float, text: string}>  $segments  ordered by start
     * @param  list<float>  $durations  spoken length of each segment, same order
     * @return array{lines: list<array{start: float, end: float, speed: float, text: string}>, late: list<int>, cut: list<int>}
     */
    public function place(array $segments, array $durations, float $clipLength): array
    {
        $maxSpeed = (float) config('content-studio.video.tts.max_speedup');
        $lines = [];
        $late = [];
        $cut = [];
        $free = 0.0;

        foreach ($segments as $i => $segment) {
            $wanted = (float) $segment['start'];
            $start = max($wanted, $free);
            $next = isset($segments[$i + 1]) ? (float) $segments[$i + 1]['start'] : $clipLength;
            $slot = max(0.1, $next - $start);
            $speed = min($maxSpeed, max(1.0, $durations[$i] / $slot));
            $end = $start + $durations[$i] / $speed;

            if ($start - $wanted > self::TOLERANCE || $end - $next > self::TOLERANCE) {
                $late[] = $i;
            }
            if ($end > $clipLength + self::TOLERANCE) {
                $cut[] = $i;
            }
            $end = min($end, $clipLength);
            $start = min($start, $clipLength);

            $lines[] = ['start' => round($start, 3), 'end' => round(max($start, $end), 3), 'speed' => round($speed, 3), 'text' => (string) $segment['text']];
            $free = $end;
        }

        return ['lines' => $lines, 'late' => $late, 'cut' => $cut];
    }
}
