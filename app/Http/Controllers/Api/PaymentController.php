<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Order\IndexOrderRequest;
use App\Http\Requests\Order\MomoIpnRequest;
use App\Http\Requests\Order\PaymentActionRequest;
use App\Services\Payment\PaymentService;

class PaymentController extends Controller
{
    public function __construct(private readonly PaymentService $payments) {}

    public function methods()
    {
        return $this->success($this->payments->methods());
    }

    public function start(PaymentActionRequest $request, string $order)
    {
        return $this->success($this->payments->start($order, $request->validated('access')));
    }

    public function ipn(MomoIpnRequest $request)
    {
        $this->payments->ipn($request->validated());

        return response()->noContent();
    }

    public function listing(IndexOrderRequest $request)
    {
        return $this->success($this->payments->listing($request->validated('filter')));
    }

    public function bank(PaymentActionRequest $request, string $order)
    {
        return $this->success($this->payments->bank($order, $request->validated()));
    }

    public function requestRefund(PaymentActionRequest $request, string $order)
    {
        return $this->success($this->payments->refund($order, $request->validated('access'), $request->validated(), false));
    }

    public function completeRefund(PaymentActionRequest $request, string $order)
    {
        return $this->success($this->payments->refund($order, null, $request->validated(), true));
    }
}
