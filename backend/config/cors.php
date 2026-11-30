<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | Here you may configure your settings for cross-origin resource sharing
    | or "CORS". This determines what cross-origin operations may execute
    | in web browsers. You are free to adjust these settings as needed.
    |
    | To learn more: https://developer.mozilla.org/en-US/docs/Web/HTTP/CORS
    |
    */

'paths' => ['api/*', 'sanctum/csrf-cookie'],

// Set CORS_ALLOWED_ORIGINS on each server (comma-separated, https only in production).
// Local development origins are only added when APP_ENV=local.
'allowed_origins' => array_values(array_filter(array_merge(
    array_map('trim', explode(',', env('CORS_ALLOWED_ORIGINS', 'https://itap.qa,https://admin.itap.qa,https://in.itap.qa,https://co.itap.qa'))),
    env('APP_ENV') === 'local' ? ['http://localhost:3000', 'http://localhost:5173', 'http://localhost:5174'] : []
))),
'allowed_methods' => ['*'],
'allowed_headers' => ['*'],
'supports_credentials' => true, 

];
