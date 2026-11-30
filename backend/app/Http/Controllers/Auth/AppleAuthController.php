<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Traits\HandlesSocialAuth;
use Laravel\Socialite\Facades\Socialite;

class AppleAuthController extends Controller
{
    use HandlesSocialAuth;

    // Old login/register handlers removed - using auto() only.

    // --- Helpers ---
    private function verifyAppleToken($token)
    {
        try {
            return Socialite::driver('apple')->userFromToken($token);
        } catch (\Exception $e) {
            \Log::error('Apple Auth Error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Auto login or auto register using Apple data.
     */
    public function auto(Request $request): JsonResponse
    {
        $request->validate(['id_token' => 'required|string']);

        // Verify Apple Token
        $appleUser = $this->verifyAppleToken($request->id_token);
        if (!$appleUser) {
            return response()->json(['message' => 'Invalid or Expired Apple Token'], 498);
        }

        $appleId = $appleUser->getId();
        $email = $appleUser->getEmail();

        $userOrResponse = $this->validateSocialUser($email, 'apple', $appleId);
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

        $nameParts = $this->parseSocialFullName($appleUser->getName());

        return $this->createSocialUserAuto(
            $email,
            'apple',
            $appleId,
            null,
            $nameParts
        );
    }
}
