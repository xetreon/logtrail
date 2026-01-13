<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Enable / Disable Logtrail
    |--------------------------------------------------------------------------
    |
    | Master kill switch for the entire package.
    | When disabled, NOTHING is sent and all hooks are no-ops.
    |
    */
    'enabled' => env('LOGTRAIL_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Logtrail API Key
    |--------------------------------------------------------------------------
    |
    | Public API key for your Logtrail project.
    | Required for authentication.
    |
    | ENV: LOGTRAIL_API_KEY
    |
    */
    'api_key' => env('LOGTRAIL_API_KEY', ''),

    /*
    |--------------------------------------------------------------------------
    | Logtrail API Secret
    |--------------------------------------------------------------------------
    |
    | Secret used to sign and authenticate requests.
    | Must be kept private.
    |
    | ENV: LOGTRAIL_API_SECRET
    |
    */
    'api_secret' => env('LOGTRAIL_API_SECRET', ''),

    /*
    |--------------------------------------------------------------------------
    | Environment Key
    |--------------------------------------------------------------------------
    |
    | Logical environment identifier (local / staging / production).
    | Used by Logtrail to group and filter logs.
    |
    | ENV: LOGTRAIL_ENV_KEY
    |
    */
    'environment' => env('LOGTRAIL_ENV_KEY', env('APP_ENV', 'production')),

    /*
    |--------------------------------------------------------------------------
    | Async Log Sending
    |--------------------------------------------------------------------------
    |
    | If true, logs are sent asynchronously (non-blocking).
    | If false, logs are sent synchronously.
    |
    | Recommended:
    | - production: true
    | - local/debug: false
    |
    */
    'async' => env('LOGTRAIL_ASYNC', true),

    /*
    |--------------------------------------------------------------------------
    | HTTP Client Timeout
    |--------------------------------------------------------------------------
    |
    | Maximum time (seconds) allowed for sending logs.
    | Short timeout ensures logging never slows down the app.
    |
    */
    'timeout' => (float) env('LOGTRAIL_TIMEOUT', 2.0),

    /*
    |--------------------------------------------------------------------------
    | Minimum Log Level
    |--------------------------------------------------------------------------
    |
    | Logs below this level will be ignored.
    | Uses Monolog level names.
    |
    | Examples: debug, info, notice, warning, error, critical
    |
    */
    'min_level' => env('LOGTRAIL_MIN_LEVEL', 'debug'),

    /*
    |--------------------------------------------------------------------------
    | Ignore Log Channels
    |--------------------------------------------------------------------------
    |
    | Prevent logs from specific channels from being sent.
    | Useful for silencing noisy or internal channels.
    |
    */
    'ignore_channels' => [
        // 'deprecations',
    ],

    /*
    |--------------------------------------------------------------------------
    | Ignore Exception Classes
    |--------------------------------------------------------------------------
    |
    | Exceptions listed here will never be reported.
    | Useful for 404s, auth exceptions, etc.
    |
    */
    'ignore_exception_classes' => [
        // \Symfony\Component\HttpKernel\Exception\NotFoundHttpException::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Request Context Enrichment
    |--------------------------------------------------------------------------
    |
    | When enabled, Logtrail automatically captures:
    | - URL
    | - HTTP method
    | - IP address
    | - Headers (sanitized)
    |
    */
    'enrich_request_context' => env('LOGTRAIL_ENRICH_REQUEST', true),

    /*
    |--------------------------------------------------------------------------
    | User Context Tracking
    |--------------------------------------------------------------------------
    |
    | When enabled, Logtrail captures authenticated user data:
    | - id
    | - email
    | - name
    |
    | Disable for strict GDPR / PII compliance.
    |
    */
    'capture_user' => env('LOGTRAIL_CAPTURE_USER', true),

    'user_resolver' => \Xetreon\LaravelLog\Support\LaravelAuthUserResolver::class,

    /*
    |--------------------------------------------------------------------------
    | Blade Sourcemap
    |--------------------------------------------------------------------------
    |
    | When enabled, compiled Blade stack traces are remapped
    | back to original .blade.php files.
    |
    | Provides accurate file names and line numbers.
    |
    */
    'blade_sourcemap' => env('LOGTRAIL_BLADE_SOURCEMAP', true),

    /*
    |--------------------------------------------------------------------------
    | Data Scrubbing & Safety
    |--------------------------------------------------------------------------
    |
    | Ensures sensitive data is never sent to Logtrail.
    | Prevents huge payloads and circular references.
    |
    */
    'scrub' => [

        /*
        | Headers to redact (case-insensitive)
        */
        'headers' => [
            'authorization',
            'cookie',
            'x-csrf-token',
            'x-xsrf-token',
            'x-api-key',
        ],

        /*
        | Payload fields to redact
        */
        'fields' => [
            'password',
            'password_confirmation',
            'current_password',
            'token',
            'access_token',
            'refresh_token',
            'api_key',
            'api_secret',
            'secret',
            'client_secret',
            'credit_card',
            'cc',
            'cvv',
        ],

        /*
        | Replacement value for scrubbed fields
        */
        'mask' => '********',

        /*
        | Normalization limits (safety guards)
        */
        'max_string' => 8000,   // Max string length
        'max_depth'  => 10,     // Max nested depth
        'max_items'  => 200,    // Max array items per level
    ],

    'backup_log_channel' => 'daily'
];
