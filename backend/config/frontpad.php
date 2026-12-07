<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Frontpad API
    |--------------------------------------------------------------------------
    |
    | Frontpad has a single global integration secret (not per-shop). Shops are
    | separated inside the payload via the kitchen's affiliate/point. The secret
    | is normally stored in the `system_settings` table under `frontpad.secret`
    | (see App\Infrastructure\Services\SystemSettings); this config value is the
    | fallback used when the setting is absent.
    |
    */

    'base_url' => env('FRONTPAD_BASE_URL', 'https://app.frontpad.ru/api/index.php'),

    'secret' => env('FRONTPAD_SECRET'),

    // Status codes we subscribe to for the status callback (`hook_status[]`).
    // Empty by default — the admin configures the real codes later.
    'hook_status' => array_values(array_filter(
        explode(',', (string) env('FRONTPAD_HOOK_STATUS', '')),
        static fn (string $code) => $code !== '',
    )),

    'timeout' => (int) env('FRONTPAD_TIMEOUT', 15),
];
