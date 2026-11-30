<?php

return [
    /*
    | Store review account (Google Play / App Store reviewers).
    | When both values are set, registering with this email replaces the previous review
    | account, and this fixed code verifies its email. Off unless configured on the server.
    | The fixed code is NEVER accepted for password reset.
    */
    'review_account' => [
        'email' => env('REVIEW_ACCOUNT_EMAIL'),
        'otp' => env('REVIEW_ACCOUNT_OTP'),
    ],

    /*
    | Super admin demo-data generators (random leads, fake analytics, fake claimed NFC tags).
    | They write made-up data into real company accounts, so they're off unless enabled.
    */
    'allow_demo_data' => (bool) env('ALLOW_DEMO_DATA', false),

    /*
    | Where raw analytics events wait before `analytics:process` aggregates them:
    | "redis" (needs Redis) or "database" (works on any host, e.g. cPanel).
    */
    'analytics_buffer' => env('ANALYTICS_BUFFER', 'redis'),

    /* Paid AI features: per-user limits (video generation is billed per second). */
    'ai' => [
        'animations_per_day' => (int) env('AI_ANIMATIONS_PER_DAY', 3),
    ],

    /* Wrong one-time-code attempts allowed per account before the code is cancelled. */
    'otp_max_attempts' => 5,
];
