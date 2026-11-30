<?php

namespace App\Traits;

use App\Models\User;
use App\Models\Company;
use App\Models\UserSocialAccount;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

trait HandlesSocialAuth
{
    /**
     * Validate social user and handle strict provider matching.
     */
    protected function validateSocialUser(?string $email, string $provider, string $providerId)
    {
        // 1. Block Company Emails
        if ($email && Company::where('email', $email)->exists()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'This email is registered as a Company. Please use the Company Portal.'
            ], 422);
        }

        $user = null;

        // 2. Resolve User by email first (Strict Provider Matching)
        if ($email) {
            $emailLower = strtolower(trim($email));
            $existingUser = User::whereRaw('LOWER(email) = ?', [$emailLower])->first();

            if ($existingUser) {
                // Check if this user is already linked to this provider with the SAME provider_id
                $socialAccount = UserSocialAccount::where('user_id', $existingUser->id)
                    ->where('provider', $provider)
                    ->where('provider_id', $providerId)
                    ->first();

                if (!$socialAccount) {
                    // Email exists but is NOT linked to this specific social account
                    $linkedAccount = UserSocialAccount::where('user_id', $existingUser->id)->first();
                    $providerName = $linkedAccount ? ucfirst($linkedAccount->provider) : 'Password/Email';

                    return response()->json([
                        'status'  => 'error',
                        'message' => "This email is already registered using $providerName. Please use your existing login method."
                    ], 422);
                }
                $user = $existingUser;
            }
        }

        // 3. If not found by email, check if the Provider ID is linked to any other email
        if (!$user) {
            $socialAccount = UserSocialAccount::where('provider', $provider)
                ->where('provider_id', $providerId)
                ->first();
            
            $user = $socialAccount ? $socialAccount->user : null;
        }

        return $user;
    }

    /**
     * Check if email is available for new social registration.
     */
    // (Uniqueness checks and full-registration flow removed — using auto-registration only)

    // (Full registration helper removed; using createSocialUserAuto instead)

    /**
     * Parse a full name into [fName, mName, lName].
     * Whitespace-only values fall back to defaults (fName: 'User', mName/lName: null).
     *
     * @return array{0: string, 1: ?string, 2: ?string}
     */
    protected function parseSocialFullName(?string $fullName): array
    {
        $sanitizeNamePart = static function (?string $value, ?string $default): ?string {
            if ($value === null) {
                return $default;
            }

            $trimmed = trim($value);

            return $trimmed === '' ? $default : $trimmed;
        };

        $normalizedFullName = $sanitizeNamePart($fullName, null);
        if ($normalizedFullName === null) {
            return ['User', null, null];
        }

        $parts = array_values(array_filter(
            preg_split('/\s+/', $normalizedFullName),
            static fn (string $part): bool => trim($part) !== ''
        ));

        if ($parts === []) {
            return ['User', null, null];
        }

        $fName = $sanitizeNamePart($parts[0], 'User') ?? 'User';
        $lName = count($parts) > 1 ? $sanitizeNamePart(array_pop($parts), null) : null;
        $mName = count($parts) > 1
            ? $sanitizeNamePart(implode(' ', array_slice($parts, 1)), null)
            : null;

        return [$fName, $mName, $lName];
    }

    /**
     * Resolve full profile image URL.
     */
    protected function resolveProfileImageUrl($user)
    {
        if (!$user->profile_image) return null;

        if (str_starts_with($user->profile_image, 'http')) {
            return $user->profile_image;
        }

        return asset('storage/' . $user->profile_image);
    }

    /**
     * Create a new user and link social account without requiring phone/password.
     * Other registration fields will be left empty or filled from provided data.
     */
    protected function createSocialUserAuto(?string $email, string $provider, string $providerId, ?string $avatarUrl = null, array $nameParts = [])
    {
        // Every account needs an email. Apple can withhold it (e.g. hidden email turned off later).
        if (! $email) {
            return response()->json([
                'status'  => 'error',
                'message' => 'We could not get an email address from your '.ucfirst($provider).' account. Please allow email sharing and try again.',
            ], 422);
        }

        return DB::transaction(function () use ($email, $provider, $providerId, $avatarUrl, $nameParts) {
            $fName = isset($nameParts[0]) ? ucfirst(strtolower(trim($nameParts[0]))) : 'User';
            $mName = isset($nameParts[1]) ? ucfirst(strtolower(trim($nameParts[1]))) : null;
            $lName = isset($nameParts[2]) ? ucfirst(strtolower(trim($nameParts[2]))) : (isset($nameParts[1]) ? ucfirst(strtolower(trim($nameParts[1]))) : null);

            // Ensure slug uniqueness with random suffix since phone is not available
            $baseSlug = preg_replace('/\s+/', '', $fName . ($mName ?? '') . ($lName ?? ''));
            $baseSlug = $baseSlug ?: 'user';
            $customSlug = $baseSlug . '-' . Str::random(6);
            while (\App\Models\User::where('profile_url_slug', $customSlug)->exists()) {
                $customSlug = $baseSlug . '-' . Str::random(4);
            }

            // Generate a random password (user will authenticate via social provider)
            $randomPassword = Str::random(40);

            $user = User::create([
                'type'              => "individual",
                'email'             => $email,
                'email_verified_at' => now(),
                'password'          => Hash::make($randomPassword),
                'fName'             => $fName,
                'mName'             => $mName,
                'lName'             => $lName,
                'phone_num'         => null,
                'profile_url_slug'  => $customSlug,
                'sex'               => null,
                'age'               => null,
                'profile_image'     => $avatarUrl,
            ]);

            // Link Social Account
            UserSocialAccount::create([
                'user_id'     => $user->id,
                'provider'    => $provider,
                'provider_id' => $providerId,
                'avatar_url'  => $avatarUrl
            ]);

            // Card is auto-created by UserObserver for all registration flows
            $card = $user->cards()->first();

            $token = $user->createToken('api-token')->plainTextToken;
            $user->profile_image_url = $user->profile_image;

            return response()->json([
                'status'  => 'login_success',
                'message' => 'Profile Created successfully',
                'token'   => $token,
                'user'    => $user,
                'card'    => $card
            ], 201);
        });
    }
}

