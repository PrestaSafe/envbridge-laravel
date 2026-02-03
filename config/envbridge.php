<?php

return [
    /*
    |--------------------------------------------------------------------------
    | EnvBridge API URL
    |--------------------------------------------------------------------------
    |
    | This value is the URL of your EnvBridge API server.
    | You can override this with the ENVBRIDGE_API_URL environment variable.
    |
    */
    'api_url' => env('ENVBRIDGE_API_URL', 'https://envbridge.com/'),

    /*
    |--------------------------------------------------------------------------
    | SSL Verification
    |--------------------------------------------------------------------------
    |
    | Set to false to disable SSL verification (useful for local development).
    | In production, always set this to true.
    |
    */
    'verify_ssl' => env('ENVBRIDGE_VERIFY_SSL', true),

    /*
    |--------------------------------------------------------------------------
    | Token Expiration
    |--------------------------------------------------------------------------
    |
    | The number of days before the authentication token expires.
    |
    */
    'token_expiration_days' => 30,

    /*
    |--------------------------------------------------------------------------
    | Default Files
    |--------------------------------------------------------------------------
    |
    | Default files to track when initializing a new project.
    |
    */
    'default_files' => [
        '.env',
        '.env.production',
        '.env.staging',
    ],
];