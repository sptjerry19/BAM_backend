<?php

namespace App\Services\ContentStudio\Contracts;

use App\Services\ContentStudio\Video\VideoException;

interface Transcriber
{
    /**
     * Speech in an audio file, with times in seconds from its start.
     *
     * @return array{language: ?string, segments: list<array{start: float, end: float, text: string, avg_logprob: float, no_speech_prob: float}>}
     *
     * @throws VideoException
     */
    public function transcribe(string $audioPath, string $workDir): array;
}
