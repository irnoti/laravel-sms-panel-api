<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Base URL
    |--------------------------------------------------------------------------
    |
    | The root of your irnoti panel API, without the "/v1" suffix —
    | the client appends that for you. Override per environment if you use
    | a staging panel.
    |
    */
    'base_url' => env('IRNOTI_API_BASE_URL', 'https://api.irnoti.com'),

    /*
    |--------------------------------------------------------------------------
    | Access key
    |--------------------------------------------------------------------------
    |
    | The per-account access key minted from the API keys page of your
    | irnoti panel (irn_live_… for production, irn_test_… for the free sandbox). Treat it like a password — never
    | commit it, only read it from the environment.
    |
    */
    'key' => env('IRNOTI_API_KEY'),

    /*
    |--------------------------------------------------------------------------
    | Timeout
    |--------------------------------------------------------------------------
    |
    | Request timeout in seconds for every call made by the client.
    |
    */
    'timeout' => (int) env('IRNOTI_API_TIMEOUT', 15),

    /*
    |--------------------------------------------------------------------------
    | Retries
    |--------------------------------------------------------------------------
    |
    | 'times' is the total number of attempts (1 disables retrying), 'sleep' the delay in ms.
    | Network errors and 5xx are retried only for GET/HEAD and for send endpoints called
    | with an idempotency key. A 429 with Retry-After of 10s or less is retried for any call.
    |
    */
    'retry' => [
        'times' => (int) env('IRNOTI_API_RETRY_TIMES', 2),
        'sleep' => (int) env('IRNOTI_API_RETRY_SLEEP', 200),
    ],

];
