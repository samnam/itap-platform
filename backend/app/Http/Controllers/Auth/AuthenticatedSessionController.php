<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthenticatedSessionController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        // At most 5 failed attempts per email + IP per minute, against password guessing.
        $throttleKey = 'login:'.Str::transliterate(Str::lower($request->email)).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            return response()->json([
                'message' => 'Too many login attempts. Please try again in '.RateLimiter::availableIn($throttleKey).' seconds.',
            ], 429);
        }

        $user = User::where('email', $request->email)->first();

        // Store-review accounts (e.g. test@itap.qa) log in with their normal stored password.
        if ($user && $user->password && Hash::check($request->password, $user->password)) {
            RateLimiter::clear($throttleKey);
            $token = $user->createToken('user_token')->plainTextToken;

            return response()->json([
                'message' => 'Login successful',
                'account_type' => $user->type,
                'data' => $user,
                'token' => $token
            ]);
        }

        $company = Company::where('email', $request->email)->first();

        if ($company && $company->password && Hash::check($request->password, $company->password)) {
            RateLimiter::clear($throttleKey);
            $token = $company->createToken('company_token')->plainTextToken;

            return response()->json([
                'message' => 'Login successful',
                'account_type' => 'company', 
                'data' => $company,
                'token' => $token
            ]);
        }

        RateLimiter::hit($throttleKey, 60);

        return response()->json([
            'message' => 'Incorrect email or password'
        ], 400);
    }

    public function destroy(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out successfully']);
    }
}