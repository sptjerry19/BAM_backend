<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\StorefrontRequest;
use App\Services\Storefront\AccountStorefront;
use Illuminate\Http\JsonResponse;

class StorefrontController extends Controller
{
    public function show(AccountStorefront $storefront): JsonResponse
    {
        return $this->success($storefront->read(auth('api')->id()));
    }

    public function update(StorefrontRequest $request, AccountStorefront $storefront): JsonResponse
    {
        return $this->success($storefront->write(auth('api')->id(), $request->validated()));
    }
}
