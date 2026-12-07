<?php

namespace App\Http\Controllers\Api\ContentStudio;

use App\Enums\ContentStudio\RightsStatus;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Http\Requests\ContentStudio\SourceMediaRequest;
use App\Models\ContentStudio\ContentSource;
use App\Services\ContentStudio\Rights\RightsException;
use App\Services\ContentStudio\Rights\RightsGate;
use App\Services\ContentStudio\Video\SourceLibrary;
use App\Services\ContentStudio\Video\VideoException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SourceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'rights_status' => ['nullable', Rule::enum(RightsStatus::class)],
            'bucket' => ['nullable', Rule::in(['news', 'reup', 'spec'])],
            'platform' => ['nullable', 'string', 'max:20'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $gate = app(RightsGate::class);
        $sources = ContentSource::query()
            ->when($filters['rights_status'] ?? null, fn ($q, $v) => $q->where('rights_status', $v))
            ->when($filters['bucket'] ?? null, fn ($q, $v) => $q->where('bucket', $v))
            ->when($filters['platform'] ?? null, fn ($q, $v) => $q->where('platform', $v))
            ->orderByDesc('id')
            ->paginate($filters['per_page'] ?? 20)
            ->through(fn (ContentSource $s) => $this->present($s, $gate));

        return ApiResponse::success($sources);
    }

    /** Register a source video page. It starts as rights_unverified and nothing is downloaded here. */
    public function store(Request $request, SourceLibrary $library, RightsGate $gate): JsonResponse
    {
        $data = $request->validate([
            'url' => ['required', 'string', 'max:2000'],
            'creator' => ['nullable', 'string', 'max:191'],
            'title' => ['nullable', 'string', 'max:500'],
            'original_caption' => ['nullable', 'string', 'max:5000'],
        ]);

        try {
            $source = $library->register($data['url'], $data['creator'] ?? null, $data['title'] ?? null, $data['original_caption'] ?? null);
        } catch (VideoException $e) {
            return ApiResponse::error($e->getMessage(), 422, data: ['code' => $e->reasonCode]);
        }

        return ApiResponse::success($this->present($source, $gate), 'Source recorded.', $source->wasRecentlyCreated ? 201 : 200);
    }

    public function media(SourceMediaRequest $request, ContentSource $source, SourceLibrary $library, RightsGate $gate): JsonResponse
    {
        if ($source->bucket !== SourceLibrary::BUCKET) {
            return ApiResponse::error('This source does not accept video files.', 422);
        }

        try {
            $library->ingest($source, $request->file('video')->getPathname(), $request->validated('basis'));
        } catch (VideoException $e) {
            return ApiResponse::error($e->getMessage(), 422, data: ['code' => $e->reasonCode]);
        }

        return ApiResponse::success($this->present($source->refresh(), $gate), 'Source file recorded.', 201);
    }

    public function rights(Request $request, ContentSource $source, RightsGate $gate): JsonResponse
    {
        $data = $request->validate([
            'rights_status' => ['required', Rule::enum(RightsStatus::class)],
            'evidence' => ['nullable', 'array'],
            'evidence.granted_by' => ['nullable', 'string', 'max:191'],
            'evidence.evidence' => ['nullable', 'string', 'max:2000'],
            'evidence.platforms' => ['nullable', 'array', 'max:10'],
            'evidence.platforms.*' => ['string', 'max:20'],
            'evidence.allow_edit' => ['nullable', 'boolean:strict'],
            'evidence.allow_commercial' => ['nullable', 'boolean:strict'],
            'evidence.allow_original_audio' => ['nullable', 'boolean:strict'],
            'evidence.expires_at' => ['nullable', 'date_format:Y-m-d'],
            'evidence.note' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $blocked = $gate->change($source, RightsStatus::from($data['rights_status']), $data['evidence'] ?? [], 'admin:'.auth('api')->id());
        } catch (RightsException $e) {
            return ApiResponse::error($e->getMessage(), 422, data: ['problems' => $e->problems]);
        }

        return ApiResponse::success(
            $this->present($source->refresh(), $gate) + ['blocked_item_ids' => $blocked],
            $blocked === [] ? 'Rights updated.' : 'Rights updated. Posts using this source were blocked.',
        );
    }

    /** @return array<string, mixed> */
    private function present(ContentSource $s, RightsGate $gate): array
    {
        $problems = $gate->problems($s);

        // publishable = the status AND the evidence allow it today
        return $s->toArray() + ['publishable' => $problems === [], 'rights_problems' => $problems];
    }
}
