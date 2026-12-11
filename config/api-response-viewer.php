<?php

return [
    /*
    |--------------------------------------------------------------------------
    | HTML response rendering
    |--------------------------------------------------------------------------
    |
    | When enabled, requests that do not explicitly prefer JSON receive the
    | interactive HTML response view. Set this to false to always return JSON.
    |
    */
    'enabled' => env('API_RESPONSE_VIEWER_ENABLED', true),

    /* The Blade view used to render the HTML representation. */
    'view' => 'api-response-viewer::response',

    /* Null follows the Laravel application locale. Supported: en, fa, de, ru. */
    'locale' => env('API_RESPONSE_VIEWER_LOCALE'),

    /* Used when the selected application/package locale is not supported. */
    'fallback_locale' => env('API_RESPONSE_VIEWER_FALLBACK_LOCALE', 'en'),

    /* Keys whose values should be replaced before rendering any viewer output. */
    'redact_keys' => [
        'password',
        'password_confirmation',
        'token',
        'access_token',
        'refresh_token',
        'bearer_token',
        'api_key',
        'x_api_key',
        'client_secret',
        'secret',
        'secret_key',
        'private_key',
        'authorization',
        'cookie',
        'set_cookie',
    ],

    /* Text used in place of values matched by redact_keys. */
    'redact_value' => env('API_RESPONSE_VIEWER_REDACT_VALUE', '[REDACTED]'),

    /* Maximum table rows/fields rendered at each level; use 0 for no limit. */
    'max_rows' => (int) env('API_RESPONSE_VIEWER_MAX_ROWS', 100),

    /* Maximum nested table depth; use 0 for no limit. */
    'max_depth' => (int) env('API_RESPONSE_VIEWER_MAX_DEPTH', 6),
];
