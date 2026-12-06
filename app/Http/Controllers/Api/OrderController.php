<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Order\CancelOrderRequest;
use App\Http\Requests\Order\IndexOrderRequest;
use App\Http\Requests\Order\PromotionRequest;
use App\Http\Requests\Order\QuoteOrderRequest;
use App\Http\Requests\Order\ReadOrderRequest;
use App\Http\Requests\Order\StoreOrderRequest;
use App\Http\Requests\Order\TransitionOrderRequest;
use App\Services\Order\OrderPricingService;
use App\Services\Order\OrderService;
use App\Services\Order\PromotionService;
use Illuminate\Http\JsonResponse;

class OrderController extends Controller
{
    public function __construct(private readonly OrderService $orders) {}

    public function store(StoreOrderRequest $request): JsonResponse
    {
        return $this->success(
            $this->orders->create($request->validated()),
            __('messages.created'),
            201
        );
    }

    public function quote(QuoteOrderRequest $request, OrderPricingService $pricing): JsonResponse
    {
        return $this->success($pricing->quote($request->validated()));
    }

    public function index(IndexOrderRequest $request): JsonResponse
    {
        return $this->success($this->orders->listing($request->validated()));
    }

    public function adminIndex(IndexOrderRequest $request): JsonResponse
    {
        return $this->success($this->orders->listing($request->validated(), true));
    }

    public function show(ReadOrderRequest $request, string $order): JsonResponse
    {
        return $this->success($this->orders->resource($this->orders->visible($order, $request->validated()['access'] ?? null)));
    }

    public function cancel(CancelOrderRequest $request, string $order): JsonResponse
    {
        return $this->success($this->orders->cancel($order, $request->validated(), $request->validated()['access'] ?? null));
    }

    public function transition(TransitionOrderRequest $request, string $order): JsonResponse
    {
        return $this->success($this->orders->transition($order, $request->validated()));
    }

    public function promotions(IndexOrderRequest $request, PromotionService $promotions): JsonResponse
    {
        return $this->success($promotions->listing($request->user()?->isAdmin() ?? false));
    }

    public function savePromotion(PromotionRequest $request, PromotionService $promotions, ?int $promotion = null): JsonResponse
    {
        return $this->success($promotions->save($request->validated(), $promotion));
    }

    public function wallet(IndexOrderRequest $request, OrderPricingService $pricing): JsonResponse
    {
        return $this->success($pricing->walletSummary($request->user()->member_id));
    }
}
