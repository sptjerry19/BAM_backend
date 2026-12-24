<?php

namespace App\Services\Badminton;

use App\Http\Responses\ApiResponse;
use Illuminate\Http\Exceptions\HttpResponseException;

/** A request that is well formed but cannot be granted. Thrown inside a transaction it undoes all of it. */
class Refusal extends HttpResponseException
{
    /** `$reason` is a key of lang/…/badminton_economy.php; the game reads it from `errors.code`. */
    public function __construct(public readonly string $reason)
    {
        parent::__construct(ApiResponse::error(__('badminton_economy.'.$reason), 409, ['code' => [$reason]]));
    }
}
