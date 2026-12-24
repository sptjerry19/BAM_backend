<?php

namespace App\Http\Controllers\Api\ContentStudio;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Services\ContentStudio\Analytics\Scorecard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AnalyticsController extends Controller
{
    public function __invoke(Request $request, Scorecard $scorecard): JsonResponse
    {
        $data = $request->validate(['range' => ['nullable', 'integer', 'min:1', 'max:180']]);

        return ApiResponse::success($scorecard->build((int) ($data['range'] ?? 28)));
    }
}
