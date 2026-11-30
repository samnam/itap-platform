<?php

namespace App\Traits;

use App\Models\OtpCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Caps wrong one-time-code attempts per account and purpose. After the limit the account's
 * codes for that purpose are deleted, so guessing can't continue: a new code must be requested.
 */
trait LimitsOtpAttempts
{
    protected function otpThrottleKey(string $column, int $accountId, string $purpose): string
    {
        return "otp:$purpose:$column:$accountId";
    }

    /** 429 response when the account is locked out for this purpose, otherwise null. */
    protected function otpLockedOut(string $key): ?JsonResponse
    {
        if (! RateLimiter::tooManyAttempts($key, config('itap.otp_max_attempts', 5))) {
            return null;
        }

        return response()->json(['message' => 'Too many incorrect codes. Please request a new code.'], 429);
    }

    protected function recordWrongOtp(string $key, string $column, int $accountId, string $purpose): void
    {
        RateLimiter::hit($key, 15 * 60);

        if (RateLimiter::tooManyAttempts($key, config('itap.otp_max_attempts', 5))) {
            OtpCode::where($column, $accountId)->where('type', $purpose)->delete();
        }
    }
}
