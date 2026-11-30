<?php

namespace App\Support;

/** The configured store-review account (see config/itap.php). Disabled unless configured. */
class ReviewAccount
{
    public static function is(?string $email): bool
    {
        $configured = config('itap.review_account.email');

        return $configured && $email && strcasecmp($configured, $email) === 0;
    }

    public static function acceptsVerificationCode(?string $email, ?string $code): bool
    {
        $otp = config('itap.review_account.otp');

        return self::is($email) && $otp && hash_equals((string) $otp, (string) $code);
    }
}
