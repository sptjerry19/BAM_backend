<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Order\IndexOrderRequest;
use App\Http\Requests\Order\StoreOrderRequest;
use App\Http\Requests\Order\UpdateOrderStatusRequest;
use App\Services\Order\OrderService;
use Illuminate\Http\JsonResponse;

class OrderController extends Controller
{
    public function __construct(private readonly OrderService $orders)
    {
    }

    public function index(IndexOrderRequest $request): JsonResponse
    {
        return $this->success($this->orders->list($request->validated()));
    }

    public function updateStatus(UpdateOrderStatusRequest $request, string $order): JsonResponse
    {
        return $this->success(
            $this->orders->changeStatus($order, $request->validated('status'), $request->validated('note'), auth('api')->id()),
            __('messages.updated')
        );
    }

    public function store(StoreOrderRequest $request): JsonResponse
    {
        return $this->success(
            $this->orders->create($request->validated()),
            __('messages.created'),
            201
        );
    }
}
