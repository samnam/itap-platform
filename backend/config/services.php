<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],
    
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'cloud_project' => env('GOOGLE_CLOUD_PROJECT_ID'),
        'cloud_location' => env('GOOGLE_CLOUD_LOCATION', 'us-central1'),
        'allowed_ids' => explode(',', env('GOOGLE_ALLOWED_CLIENT_IDS', '')),
        'maps_api_key' => env('GOOGLE_MAPS_API_KEY'),
    ],

    'apple' => [
        'client_id' => env('APPLE_CLIENT_ID'),
        'client_secret' => env('APPLE_CLIENT_SECRET'),
        'redirect' => env('APPLE_REDIRECT_URI'),
        'team_id' => env('APPLE_TEAM_ID'),
        'key_id' => env('APPLE_KEY_ID'),
        'private_key' => (function() {
            $path = env('APPLE_PRIVATE_KEY_PATH');
            if (!$path || str_starts_with($path, '-----')) {
                return $path;
            }
            // Check absolute path or relative to base_path
            $fullPath = str_starts_with($path, '/') ? $path : base_path($path);
            return 'file://' . $fullPath;
        })(),
        'wallet_certificate' => (function() {
            $path = env('APPLE_WALLET_CERTIFICATE');
            if (!$path || str_starts_with($path, '-----')) {
                return $path;
            }
            // Check absolute path or relative to base_path
            $fullPath = str_starts_with($path, '/') ? $path : base_path($path);
            return 'file://' . $fullPath;
        })(),
        'wallet_certificate_password' => env('APPLE_WALLET_CERTIFICATE_PASSWORD', ''),
        'wallet_pass_type_identifier' => env('APPLE_WALLET_PASS_TYPE_IDENTIFIER'),
        'wallet_pass_auth_token' => env('APPLE_WALLET_PASS_AUTH_TOKEN'),
        'wallet_pass_web_service_url' => env('APPLE_WALLET_PASS_WEB_SERVICE_URL'),
        'wallet_pass_wwdr_certificate' => (function() {
            $path = env('APPLE_WALLET_WWDR_CERTIFICATE');
            if (!$path || str_starts_with($path, '-----')) {
                return $path;
            }
            $fullPath = str_starts_with($path, '/') ? $path : base_path($path);
            return 'file://' . $fullPath;
        })(),
    ],

    'gemini' => [
        'gemini_key' => env('GEMINI_KEY_ID'),
        // Pricing per 1M tokens (used for cost calculation)
        'input_price_per_million' => (float) env('GEMINI_INPUT_PRICE_PER_MILLION', 0.30),
        'output_price_per_million' => (float) env('GEMINI_OUTPUT_PRICE_PER_MILLION', 2.50),
    ],

    'veo' => [
        // Cost per second for fast mode (720p)
        'cost_per_second' => (float) env('VEO_COST_PER_SECOND', 0.15),
    ],

    'wallet_pass' => [
        'qr_service_url' => env('WALLET_QR_SERVICE_URL', 'http://itap.qa:3005/generate-qr'),
        'qr_background' => env('WALLET_QR_BACKGROUND'),
        'logo_digital_hands' => 'images/wallet-pass/digital-hands-logo.png',
        'logo_itap' => 'images/wallet-pass/itap-logo.png',
        'font_path' => env('WALLET_PASS_FONT_PATH'),
    ],

];
