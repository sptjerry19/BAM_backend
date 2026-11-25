<?php

namespace App\Jobs\ContentStudio;

use App\Enums\ContentStudio\ContentStatus;
use App\Services\ContentStudio\Ai\AiException;
use App\Services\ContentStudio\Pipeline\NonRetryableStepException;
use App\Services\ContentStudio\Pipeline\StepDispatcher;
use App\Services\ContentStudio\Pipeline\StepRunner;
use App\Services\ContentStudio\State\ContentStateMachine;
use App\Services\ContentStudio\Video\VideoException;
use App\Services\ContentStudio\Video\VideoPipeline;
use RuntimeException;

/** Video pipeline, part 2 (queue content): the Vietnamese script, title and caption. */
class TranslateVideo extends ItemPipelineJob
{
    public function __construct(string $runId)
    {
        parent::__construct($runId);
        // up to three 150s requests; with the lease grace this stays below the redis retry_after (660s)
        $this->timeout = 540;
    }

    public function handle(StepRunner $runner, VideoPipeline $pipeline, ContentStateMachine $states, StepDispatcher $dispatcher): void
    {
        if (($loaded = $this->load()) === null) {
            return;
        }
        [$run, $item] = $loaded;

        $translate = $this->execute($runner, $run, 'translate', function () use ($pipeline, $item, $run) {
            $transcript = $run->steps()->where('step_name', 'transcribe')->where('status', 'succeeded')->latest('attempt')->first()?->output_json
                ?? throw new RuntimeException('The run has no finished transcript.');
            try {
                return $pipeline->script($item->fresh(), $transcript);
            } catch (AiException $e) {
                if ($e->kind === 'disabled') {
                    // nothing to retry: a person has to switch AI on (or recreate the item with --mock-ai)
                    return ['verdict' => 'blocked', 'reason' => 'ai_unavailable: '.$e->getMessage()];
                }
                throw $e->retryable() ? $e : new NonRetryableStepException($e->getMessage(), 0, $e);
            } catch (VideoException $e) {
                throw $e->retryable ? $e : new NonRetryableStepException($e->getMessage(), 0, $e);
            }
        });
        if (! $translate->isCompleted()) {
            return;
        }
        if ($translate->output['verdict'] !== 'ok') {
            $this->settle($states, $item, ContentStatus::Blocked, (string) $translate->output['reason'], $run);

            return;
        }
        if ($this->advance($states, $item, ContentStatus::Scripted, $run) === null) {
            return;
        }

        $dispatcher->dispatch($run->fresh(), RenderVideoItem::class, [$run->id]);
    }
}
