<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Stripe Configuration
    |--------------------------------------------------------------------------
    */

    'key'    => env('STRIPE_KEY'),
    'secret' => env('STRIPE_SECRET'),
    'webhook' => [
        'secret'    => env('STRIPE_WEBHOOK_SECRET'),
        'tolerance' => env('STRIPE_WEBHOOK_TOLERANCE', 300),
    ],

    /*
    |--------------------------------------------------------------------------
    | Stripe Connect
    |--------------------------------------------------------------------------
    */
    'connect' => [
        'client_id' => env('STRIPE_CLIENT_ID'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Marketplace Settings
    |--------------------------------------------------------------------------
    */
    'application_fee_percent' => env('STRIPE_APPLICATION_FEE_PERCENT', 10),
    'payout_hold_days'        => env('STRIPE_PAYOUT_HOLD_DAYS', 7),

];
