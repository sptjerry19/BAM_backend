<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Booking\StoreBookingRequest;
use App\Http\Requests\Booking\ManageBookingRequest;
use App\Http\Requests\Booking\AdminBookingRequest;
use App\Services\Booking\BookingManagement;
use App\Services\Booking\BookingService;
use Illuminate\Http\JsonResponse;

class BookingController extends Controller
{
    public function __construct(private readonly BookingService $bookings, private readonly BookingManagement $management)
    {
    }

    public function index(): JsonResponse
    {
        return $this->success($this->management->listing(null,null,1,false));
    }

    public function show(string $group): JsonResponse
    {
        return $this->success($this->management->detail($group));
    }

    public function change(ManageBookingRequest $request,string $group): JsonResponse
    {
        return $this->success($this->management->change($group,$request->validated('action'),$request->validated()));
    }

    public function calendar(ManageBookingRequest $request): JsonResponse
    {
        return $this->success($this->management->calendar((int)$request->validated('court_id'),$request->validated('booking_date'),(int)$request->validated('days')));
    }

    public function place(AdminBookingRequest $request): JsonResponse
    {
        return $this->success($this->bookings->create($request->validated(),(int)$request->validated('member_id')),__('messages.created'),201);
    }

    public function close(ManageBookingRequest $request): JsonResponse
    {
        return $this->success($this->management->close($request->validated()),__('messages.created'),201);
    }

    public function lift(ManageBookingRequest $request,int $closure): JsonResponse
    {
        $this->management->lift($closure,$request->validated('reason'));
        return $this->success();
    }

    public function store(StoreBookingRequest $request): JsonResponse
    {
        return $this->success(
            $this->bookings->create($request->validated()),
            __('messages.created'),
            201
        );
    }
}
