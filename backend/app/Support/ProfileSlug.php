<?php

namespace App\Support;

/**
 * Builds the name part of a profile URL slug. Only letters (any script, so Arabic names stay
 * readable) and digits are kept: slugs appear in URLs and in the NFC landing page.
 * Existing slugs are never rewritten here (they're printed on cards and QR codes).
 */
class ProfileSlug
{
    public static function base(?string ...$names): string
    {
        $joined = implode('', array_map(fn ($n) => (string) $n, $names));
        $clean = preg_replace('/[^\p{L}\p{N}]+/u', '', $joined) ?? '';

        return $clean !== '' ? mb_substr($clean, 0, 60) : 'user';
    }
}
