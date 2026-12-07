<?php

namespace App\Jobs\ContentStudio;

use App\Enums\ContentStudio\ContentStatus;
use App\Enums\ContentStudio\RunStatus;
use App\Services\ContentStudio\Pipeline\CarouselPipeline;
use App\Services\ContentStudio\Pipeline\NonRetryableStepException;
use App\Services\ContentStudio\Pipeline\StepRunner;
use App\Services\ContentStudio\State\ContentStateMachine;
use App\Services\ContentStudio\Video\VideoException;
use App\Services\ContentStudio\Video\VideoProducer;

/** Video pipeline, part 3 (queue content-media): voice-over and render, quality check, export. */
class RenderVideoItem extends ItemPipelineJob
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

    public function handle(StepRunner $runner, VideoProducer $producer, CarouselPipeline $pipeline, ContentStateMachine $states): void
    {
        if (($loaded = $this->load()) === null) {
            return;
        }
        [$run, $item] = $loaded;

        if (($item = $this->advance($states, $item, ContentStatus::Producing, $run)) === null) {
            return;
        }
        $expected = ['disk' => $producer->disk(), 'path' => $producer->manifestPath($item, $producer->currentVersion($item))];
        $render = $this->execute($runner, $run, 'render', function () use ($producer, $item) {
            try {
                $result = $producer->produce($item->fresh());
            } catch (VideoException $e) {
                if ($e->reasonCode === 'blocked_rights') {
                    return ['verdict' => 'blocked', 'reason' => $e->getMessage()];
                }
                throw $e->retryable ? $e : new NonRetryableStepException($e->getMessage(), 0, $e);
            }

            return ['verdict' => 'ok', 'version' => $result['version'], 'reused' => $result['reused']];
        }, ['expected_output' => $expected]);
        if (! $render->isCompleted()) {
            return;
        }
        // a step recovered from its output file has no verdict: the render exists, so it passed
        if (($render->output['verdict'] ?? 'ok') !== 'ok') {
            $this->settle($states, $item, ContentStatus::Blocked, (string) $render->output['reason'], $run);

            return;
        }

        if (($item = $this->advance($states, $item, ContentStatus::QualityCheck, $run)) === null) {
            return;
        }
        // the quality gate and the export package work for both content types
        $quality = $this->execute($runner, $run, 'quality_check', fn () => $pipeline->quality($item));
        if (! $quality->isCompleted()) {
            return;
        }
        $verdict = $quality->output['verdict'];
        if ($verdict !== 'ready') {
            $status = $verdict === 'needs_review' ? ContentStatus::NeedsReview : ContentStatus::Blocked;
            $this->settle($states, $item, $status, (string) $quality->output['summary'], $run);

            return;
        }
        if ($item->brief_json['web_review_required'] ?? false) {
            $this->settle($states, $item, ContentStatus::NeedsReview, __('messages.content_studio.review_required'), $run);

            return;
        }
        if (($item = $this->advance($states, $item, ContentStatus::Ready, $run)) === null) {
            return;
        }

        $export = $this->execute($runner, $run, 'export', fn () => $pipeline->export($item));
        if ($export->isCompleted()) {
            $run->fresh()->markFinished(RunStatus::Succeeded);
        }
    }
}
