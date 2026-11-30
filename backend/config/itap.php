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

    /* Wrong one-time-code attempts allowed per account before the code is cancelled. */
    'otp_max_attempts' => 5,
];
