<?php

namespace App\Jobs\ContentStudio;

use App\Enums\ContentStudio\ContentStatus;
use App\Services\ContentStudio\Pipeline\NonRetryableStepException;
use App\Services\ContentStudio\Pipeline\StepDispatcher;
use App\Services\ContentStudio\Pipeline\StepRunner;
use App\Services\ContentStudio\State\ContentStateMachine;
use App\Services\ContentStudio\Video\VideoException;
use App\Services\ContentStudio\Video\VideoPipeline;

/**
 * Video pipeline, part 1 (queue content-media): rights check, then speech to text.
 * Continues with TranslateVideo on the `content` queue, the only place AI is called.
 */
class PrepareVideoTranscript extends ItemPipelineJob
{
    public function __construct(string $runId)
    {
        parent::__construct($runId);
        $this->timeout = 1800;
    }

    protected function route(): void
    {
        $this->onConnection(config('content-studio.queues.media_connection'))->onQueue(config('content-studio.queues.media'));
    }

    public function handle(StepRunner $runner, VideoPipeline $pipeline, ContentStateMachine $states, StepDispatcher $dispatcher): void
    {
        if (($loaded = $this->load()) === null) {
            return;
        }
        [$run, $item] = $loaded;

        $verify = $this->execute($runner, $run, 'verify', fn () => $pipeline->verify($item));
        if (! $verify->isCompleted()) {
            return;
        }
        if ($verify->output['verdict'] !== 'ok') {
            $this->settle($states, $item, ContentStatus::Blocked, (string) $verify->output['reason'], $run);

            return;
        }
        if (($item = $this->advance($states, $item, ContentStatus::Researching, $run)) === null) {
            return;
        }

        $transcribe = $this->execute($runner, $run, 'transcribe', function () use ($pipeline, $item) {
            try {
                return $pipeline->transcript($item);
            } catch (VideoException $e) {
                throw $e->retryable ? $e : new NonRetryableStepException($e->getMessage(), 0, $e);
            }
        });
        if (! $transcribe->isCompleted()) {
            return;
        }
        if ($transcribe->output['verdict'] !== 'ok') {
            $this->settle($states, $item, ContentStatus::Blocked, (string) $transcribe->output['reason'], $run);

            return;
        }
        if ($this->advance($states, $item, ContentStatus::SourceVerified, $run) === null) {
            return;
        }

        $dispatcher->dispatch($run->fresh(), TranslateVideo::class, [$run->id]);
    }
}
