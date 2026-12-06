<?php

namespace App\Http\Controllers\Api\ContentStudio;

use App\Enums\ContentStudio\PublicationStatus;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\ContentStudio\ContentItem;
use App\Models\ContentStudio\ContentPublication;
use App\Services\ContentStudio\Analytics\Metrics;
use App\Services\ContentStudio\Publishing\PublicationService;
use App\Services\ContentStudio\Publishing\PublishException;
use App\Services\ContentStudio\State\InvalidContentTransition;
use App\Services\ContentStudio\State\StaleContentItem;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PublicationController extends Controller
{
    public function __construct(private readonly PublicationService $publications) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(PublicationStatus::class)],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        return ApiResponse::success(
            ContentPublication::query()
                ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
                ->with(['item:id,title,slot,content_type', 'snapshots' => fn ($q) => $q->orderBy('captured_at')->orderBy('id')])
                ->orderByDesc('id')
                ->paginate($filters['per_page'] ?? 20)
                ->through(function (ContentPublication $p) {
                    $latest = $p->snapshots->last();

                    return $p->only(['id', 'content_item_id', 'provider', 'status', 'scheduled_at', 'published_at', 'public_url', 'attempts', 'error_code', 'error_message'])
                        + ['title' => $p->item?->title, 'privacy_level' => $p->options_json['privacy_level'] ?? null,
                            'metrics' => $latest?->only(['captured_at', 'source', 'views', 'likes', 'comments', 'shares', 'avg_watch_seconds', 'completion_rate'])];
                })
        );
    }

    /** What the publish screen needs before consent can be asked. */
    public function preview(ContentItem $item): JsonResponse
    {
        return ApiResponse::success($this->publications->preview($item));
    }

    public function store(Request $request, ContentItem $item): JsonResponse
    {
        $data = $request->validate([
            'lock_version' => ['required', 'integer'],
            'render_version' => ['required', 'integer'],
            'accepted' => ['present', 'array'],
            'accepted.*' => ['string', 'max:60'],
            'scheduled_at' => ['nullable', 'date'],
            'privacy_level' => ['required', 'string', 'max:40'],
            'title' => ['nullable', 'string', 'max:300'],
            'caption' => ['nullable', 'string', 'max:5000'],
            // strict booleans: "false" as text must never count as consent or as a choice
            'consent' => ['required', 'boolean:strict'],
            'allow_comment' => ['nullable', 'boolean:strict'],
            'allow_duet' => ['nullable', 'boolean:strict'],
            'allow_stitch' => ['nullable', 'boolean:strict'],
            'commercial' => ['nullable', 'boolean:strict'],
            'your_brand' => ['nullable', 'boolean:strict'],
            'branded_content' => ['nullable', 'boolean:strict'],
            'ai_generated' => ['nullable', 'boolean:strict'],
            'auto_add_music' => ['nullable', 'boolean:strict'],
        ]);

        return $this->decide(function () use ($item, $data) {
            $publication = $this->publications->schedule($item, $data, $this->actor());

            return ApiResponse::success(
                $publication->only(['id', 'status', 'scheduled_at']),
                'Queued. It is sent at the chosen time while this server is running; TikTok may then take a few minutes to show it.',
                201,
            );
        });
    }

    public function manual(Request $request, ContentItem $item): JsonResponse
    {
        $data = $request->validate([
            'lock_version' => ['required', 'integer'],
            'url' => ['required', 'string', 'max:500'],
            'published_at' => ['nullable', 'date'],
        ]);

        return $this->decide(fn () => ApiResponse::success(
            $this->publications->recordManual($item, $data, $this->actor())->only(['id', 'status', 'published_at', 'public_url']),
            'Recorded as published by hand.',
            201,
        ));
    }

    public function cancel(ContentPublication $publication): JsonResponse
    {
        return $this->decide(function () use ($publication) {
            $this->publications->cancel($publication, $this->actor());

            return ApiResponse::success(['status' => PublicationStatus::Cancelled->value], 'The queued post was cancelled.');
        });
    }

    public function resolve(Request $request, ContentPublication $publication): JsonResponse
    {
        $data = $request->validate([
            'posted' => ['required', 'boolean:strict'],
            'url' => ['nullable', 'required_if:posted,true', 'string', 'max:500'],
        ]);

        return $this->decide(fn () => ApiResponse::success(
            $this->publications->resolve($publication, $data['posted'], $data['url'] ?? null, $this->actor())->only(['id', 'status', 'public_url']),
            $data['posted'] ? 'Recorded as published.' : 'Recorded as not posted. The item is ready again.',
        ));
    }

    /** Numbers typed in from the TikTok app. */
    public function metrics(Request $request, ContentPublication $publication, Metrics $metrics): JsonResponse
    {
        $whole = ['nullable', 'integer', 'min:0', 'max:100000000000'];
        $data = $request->validate([
            'views' => $whole, 'likes' => $whole, 'comments' => $whole, 'shares' => $whole, 'profile_views' => $whole,
            'avg_watch_seconds' => ['nullable', 'numeric', 'min:0', 'max:3600'],
            'completion_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);
        if ($publication->status !== PublicationStatus::Published) {
            return ApiResponse::error('Only a published post has numbers.', 422);
        }
        $data = array_filter($data, fn ($v) => $v !== null);
        if ($data === []) {
            return ApiResponse::error('Enter at least one number.', 422);
        }
        $metrics->record($publication, 'manual', now(), $data);

        return ApiResponse::success($data, 'Saved.', 201);
    }

    private function decide(Closure $action): JsonResponse
    {
        try {
            return $action();
        } catch (PublishException $e) {
            return ApiResponse::error($e->getMessage(), $e->status, data: ['code' => $e->reasonCode, 'findings' => $e->findings]);
        } catch (StaleContentItem|InvalidContentTransition) {
            return ApiResponse::error('The item changed in the meantime. Reload it and decide again.', 409, data: ['code' => 'item_changed']);
        }
    }

    private function actor(): string
    {
        return 'admin:'.auth('api')->id();
    }
}
