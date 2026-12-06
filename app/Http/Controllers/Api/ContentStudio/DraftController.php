<?php

namespace App\Http\Controllers\Api\ContentStudio;

use App\Http\Controllers\Controller;
use App\Http\Requests\ContentStudio\DraftRequest;
use App\Http\Responses\ApiResponse;
use App\Models\ContentStudio\ContentItem;
use App\Services\ContentStudio\Review\WebDrafts;
use App\Services\ContentStudio\Video\VideoException;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;

class DraftController extends Controller
{
    public function store(DraftRequest $request, WebDrafts $drafts): JsonResponse
    {
        try {
            $result = $drafts->create($request->validated(), 'admin:'.auth('api')->id());
            return ApiResponse::success($result, status: $result['replayed'] ? 200 : 202);
        } catch (VideoException $e) {
            return ApiResponse::error($e->getMessage(), 422, data: ['code' => $e->reasonCode]);
        } catch (HttpException $e) {
            return ApiResponse::error($e->getMessage(), $e->getStatusCode());
        }
    }

    public function update(DraftRequest $request, ContentItem $item, WebDrafts $drafts): JsonResponse
    {
        try {
            return ApiResponse::success($drafts->edit($item, $request->validated(), 'admin:'.auth('api')->id()), status: 202);
        } catch (VideoException $e) {
            return ApiResponse::error($e->getMessage(), 422, data: ['code' => $e->reasonCode]);
        } catch (HttpException $e) {
            return ApiResponse::error($e->getMessage(), $e->getStatusCode());
        }
    }
}
