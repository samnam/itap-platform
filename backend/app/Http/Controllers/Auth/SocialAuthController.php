<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\JsonResponse;
use App\Traits\HandlesSocialAuth;

class SocialAuthController extends Controller
{
    use HandlesSocialAuth;

    // Old login/register handlers removed - using auto() only.

    /**
     * Auto login or auto register using Google data.
     * If user exists -> login. Otherwise create minimal profile and login.
     */
    public function auto(Request $request): JsonResponse
    {
        $request->validate(['id_token' => 'required|string']);

        // Verify Google Token
        $googleUser = $this->verifyGoogleToken($request->id_token);
        if (!$googleUser) {
            return response()->json(['message' => 'Invalid or Expired Google Token'], 498);
        }

        $email = $googleUser['email'] ?? null;
        $providerId = $googleUser['sub'] ?? null;

        // Validate social user (company checks and strict provider matching)
        $userOrResponse = $this->validateSocialUser($email, 'google', $providerId);
        if ($userOrResponse instanceof JsonResponse) {
            return $userOrResponse;
        }

        $user = $userOrResponse;

        if ($user) {
            $token = $user->createToken('api-token')->plainTextToken;
            $user->profile_image_url = $this->resolveProfileImageUrl($user);

            return response()->json([
                'status'  => 'login_success',
                'message' => 'Login success',
                'token'   => $token,
                'user'    => $user
            ]);
        }

        // Auto register with minimal data
        $fullName = $googleUser['name'] ?? '';
        $parts = preg_split('/\s+/', trim($fullName));
        $fName = $parts[0] ?? 'User';
        $lName = count($parts) > 1 ? array_pop($parts) : null;
        $mName = count($parts) > 1 ? (count($parts) > 1 ? implode(' ', array_slice($parts, 1, -1)) : null) : null;

        $nameParts = [$fName, $mName, $lName];

        return $this->createSocialUserAuto(
            $email,
            'google',
            $providerId,
            $googleUser['picture'] ?? null,
            $nameParts
        );
    }

    // --- Helpers ---
    private function verifyGoogleToken($token)
    {
        try {
            $response = Http::get('https://oauth2.googleapis.com/tokeninfo', ['id_token' => $token]);
            
            if ($response->failed()) {
                // \Log::error('Google Verify Failed: ' . $response->body());
                return null;
            }
            
            $data = $response->json();
            $audience = $data['aud'] ?? null;

            $allowedIds = config('services.google.allowed_ids', []);
            
            $webClientId = config('services.google.client_id');

            if (!is_array($allowedIds)) {
                $allowedIds = [];
            }
            if ($webClientId) {
                $allowedIds[] = $webClientId;
            }

            if (!in_array($audience, $allowedIds)) {
                 // \Log::warning("Unauthorized Google Client ID: " . $audience);
                return null;
            }

            $iss = $data['iss'] ?? '';
            if (!in_array($iss, ['accounts.google.com', 'https://accounts.google.com'])) {
                return null;
            }

            return $data;

        } catch (\Exception $e) {
            return null;
        }
    }
}
