<?php

namespace App\Services\ContentStudio\Video;

use App\Services\ContentStudio\Ops\ContentEventLogger;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;

/** Runs ffmpeg, ffprobe and the Python helpers: argv arrays only, never a shell. */
class ToolRunner
{
    public function __construct(private readonly ContentEventLogger $events) {}

    /**
     * @param  list<string>  $command
     * @return string standard output
     *
     * @throws VideoException
     */
    public function run(array $command, int $timeout, ?string $workingDirectory = null): string
    {
        $tool = basename($command[1] ?? '') !== '' && str_ends_with($command[1] ?? '', '.py') ? basename($command[1]) : basename($command[0]);

        $process = new Process($command, $workingDirectory);
        $process->setTimeout($timeout);
        try {
            $process->run();
        } catch (ProcessTimedOutException) {
            throw new VideoException('tool_timeout', "{$tool} did not finish within {$timeout}s.", retryable: true);
        }

        if (! $process->isSuccessful()) {
            $error = $this->events->scrub(mb_substr(trim($process->getErrorOutput()), -600));
            // exit 2 = our helpers' "this input can never work"; 127 = tool not installed
            $retryable = ! in_array($process->getExitCode(), [2, 127], true);

            throw new VideoException('tool_failed', "{$tool} failed (exit {$process->getExitCode()}): {$error}", $retryable);
        }

        return $process->getOutput();
    }
}
