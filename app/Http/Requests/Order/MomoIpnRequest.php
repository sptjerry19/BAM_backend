<?php

namespace App\Http\Requests\Order;

use App\Http\Requests\Concerns\HasApiValidationMessages;
use Illuminate\Foundation\Http\FormRequest;

class MomoIpnRequest extends FormRequest
{
    use HasApiValidationMessages;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'partnerCode' => 'required|string|max:50', 'orderId' => 'required|string|max:40',
            'requestId' => 'required|string|max:50', 'amount' => 'required|integer|min:1|max:50000000',
            'transId' => 'required|integer|min:0', 'responseTime' => 'required|integer',
            'resultCode' => 'required|integer', 'signature' => 'required|string|size:64',
            'extraData' => 'present|nullable|string|max:1000', 'message' => 'present|nullable|string|max:1000',
            'orderInfo' => 'required|string|max:255', 'orderType' => 'present|nullable|string|max:50',
            'payType' => 'present|nullable|string|max:50',
        ];
    }
}
