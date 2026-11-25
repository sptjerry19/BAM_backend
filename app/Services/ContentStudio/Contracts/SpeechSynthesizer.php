<?php

namespace App\Services\ContentStudio\Contracts;

use App\Services\ContentStudio\Video\VideoException;

interface SpeechSynthesizer
{
    /** Name of engine and voice, recorded in the render manifest. */
    public function voice(): string;

    /**
     * One audio file per line.
     *
     * @param  list<array{id: int, text: string}>  $lines
     * @return array<int, string> line id => audio file path
     *
     * @throws VideoException
     */
    public function synthesize(array $lines, string $workDir): array;
}
