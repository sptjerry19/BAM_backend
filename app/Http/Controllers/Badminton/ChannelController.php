<?php

namespace App\Http\Controllers\Badminton;

use App\Http\Controllers\Controller;
use App\Http\Requests\Badminton\ChannelMessageRequest;
use App\Http\Requests\Badminton\ChannelReportRequest;
use App\Http\Requests\Badminton\ChannelReviewRequest;
use App\Services\Badminton\Channel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChannelController extends Controller
{
    public function __construct(private readonly Channel $channel) {}

    public function show(Request $request): JsonResponse
    {
        return $this->success($this->channel->status($request->user('api')));
    }

    public function messages(Request $request): JsonResponse
    {
        return $this->success($this->channel->messages($request->user('api')));
    }

    public function send(ChannelMessageRequest $request): JsonResponse
    {
        $data = $request->validated();

        return $this->success($this->channel->send($request->user('api'), $data['body'], $data['client_message_id']));
    }

    public function report(ChannelReportRequest $request, int $message): JsonResponse
    {
        $this->channel->report($request->user('api'), $message, $request->validated()['reason']);

        return $this->success(null);
    }

    public function reports(): JsonResponse
    {
        return $this->success($this->channel->reports());
    }

    public function review(ChannelReviewRequest $request, int $report): JsonResponse
    {
        $this->channel->review($request->user('api'), $report, $request->validated()['status'], $request->boolean('hide'));

        return $this->success(null);
    }
}
