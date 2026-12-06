<?php

return [
    'bank' => [
        'enabled' => env('BANK_TRANSFER_ENABLED', false),
        'name' => env('BANK_TRANSFER_BANK'),
        'account' => env('BANK_TRANSFER_ACCOUNT'),
        'beneficiary' => env('BANK_TRANSFER_BENEFICIARY'),
    ],
    'momo' => [
        'enabled' => env('MOMO_ENABLED', false),
        'partner' => env('MOMO_PARTNER_CODE'),
        'access' => env('MOMO_ACCESS_KEY'),
        'secret' => env('MOMO_SECRET_KEY'),
        'ipn' => env('MOMO_IPN_URL'),
        'return' => env('MOMO_RETURN_URL'),
    ],
];
