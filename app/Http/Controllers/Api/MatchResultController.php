<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Ranking\MatchResultRequest;
use App\Services\Ranking\CompetitiveResults;
use Illuminate\Http\JsonResponse;

class MatchResultController extends Controller
{
    public function index(CompetitiveResults $results): JsonResponse
    {
        return $this->success($results->list());
    }

    public function store(MatchResultRequest $request, CompetitiveResults $results): JsonResponse
    {
        return $this->success($results->create($request->validated(), auth('api')->id()), __('messages.created'), 201);
    }

    public function update(MatchResultRequest $request, int $match, CompetitiveResults $results): JsonResponse
    {
        return $this->success($results->update($match, $request->validated(), auth('api')->id()));
    }
}
