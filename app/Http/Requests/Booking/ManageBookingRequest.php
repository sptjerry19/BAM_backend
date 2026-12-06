<?php

namespace App\Http\Requests\Booking;

use App\Http\Requests\Concerns\HasApiValidationMessages;
use Illuminate\Foundation\Http\FormRequest;

class ManageBookingRequest extends FormRequest
{
    use HasApiValidationMessages;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return match($this->route()->getName()) {
            'bookings.change' => [
                'action'=>'required|in:cancel,reschedule,collect','revision'=>'required|integer|min:1',
                'reason'=>'required|string|max:1000','expected_total'=>'required_if:action,reschedule,collect|integer|min:0',
                'booking_date'=>'required_if:action,reschedule|date_format:Y-m-d','slots'=>'required_if:action,reschedule|array|min:1|max:40',
                'slots.*.court_number'=>'required|integer|min:1','slots.*.start_time'=>'required|date_format:H:i',
                'slots.*.hours'=>'required|numeric|min:0.5|max:12',
            ],
            'bookings.calendar' => ['court_id'=>'required|integer|exists:courts,id','booking_date'=>'required|date_format:Y-m-d','days'=>'required|in:1,7'],
            'bookings.close' => ['court_id'=>'required|integer|exists:courts,id','booking_date'=>'required|date_format:Y-m-d','court_number'=>'required|integer|min:1','start_time'=>'required|date_format:H:i','hours'=>'required|numeric|min:0.5|max:24','reason'=>'required|string|max:1000'],
            'bookings.lift' => ['reason'=>'required|string|max:1000'],
            default => [],
        };
    }
}
