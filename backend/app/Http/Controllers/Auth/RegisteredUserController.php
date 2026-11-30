<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Company;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Support\Str;

class RegisteredUserController extends Controller
{
    public function storeIn(Request $request): JsonResponse
    {
        // 1. Validation FIRST (عشان نضمن ان البيانات موجودة قبل ما نستخدمها في التحديث)
        $request->validate([
            'fName' => ['required', 'string', 'max:255'],
            'mName' => ['nullable', 'string', 'max:255'],
            'lName' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255'],
            'password' => ['required', \Illuminate\Validation\Rules\Password::defaults()],
            'phone_num' => ['required', 'string', 'max:20'],
            'sex' => ['nullable', 'string', 'max:20'],
            'age' => ['nullable'],
            'type' => ['nullable', 'string', 'in:individual,review'],
        ]);

        // 2. Formatting Names 
        $formattedFName = ucfirst(strtolower(trim($request->fName)));
        $formattedMName = $request->mName ? ucfirst(strtolower(trim($request->mName))) : null;
        $formattedLName = ucfirst(strtolower(trim($request->lName)));

        // Store-review account is recreated on each review registration (config/itap.php).
        if (\App\Support\ReviewAccount::is($request->email)) {
            Company::where('email', $request->email)->delete();
        }
        
        // 3. Check if Email exists as a Company
        $existingCompany = Company::where('email', $request->email)->first();

        if ($existingCompany && $existingCompany->hasVerifiedEmail()) {
            return response()->json([
                'message' => 'The email has already been taken as a Company.',
                'errors' => ['email' => ['The email has already been taken as a Company.']]
            ], 422);
        }

        // Store-review account is recreated on each review registration (config/itap.php).
        if (\App\Support\ReviewAccount::is($request->email)) {
            User::where('email', $request->email)->delete();
        }

        // 4. Check if User exists
        $existingUser = User::where('email', $request->email)->first();

        if ($existingUser) {
            // Case A: User exists and is verified -> Reject
            if ($existingUser->hasVerifiedEmail()) {
                return response()->json([
                    'message' => 'The email has already been taken.',
                    'errors' => ['email' => ['The email has already been taken.']]
                ], 422);
            }

            // Case B: User exists but NOT verified -> Update & Resend OTP
            $existingUser->update([
                'fName' => $formattedFName,
                'mName' => $formattedMName,
                'lName' => $formattedLName,
                'password' => Hash::make($request->password),
                'phone_num' => $request->phone_num,
                'sex' => $request->sex,
                'age' => $request->age,
                'type' => $request->type ?? $existingUser->type ?? 'individual',
            ]);

            // Create Token
            $token = $existingUser->createToken('auth_token')->plainTextToken;

            return response()->json([
                'message' => 'User already exists but not verified. New verification code sent.',
                'user' => $existingUser,
                'token' => $token
            ], 200);
        }

        // 5. New User Logic (Slug Generation)
        $cleanPhone = preg_replace('/\D/', '', $request->phone_num);
        $lastFiveDigits = (strlen($cleanPhone) >= 5) ? substr($cleanPhone, -5) : rand(10000, 99999);

        // Create Slug
        $customSlug = \App\Support\ProfileSlug::base($formattedFName, $formattedMName, $formattedLName) . '-' . $lastFiveDigits;

        // Unique Check Loop
        if (User::where('profile_url_slug', $customSlug)->exists()) {
            $customSlug .= '-' . rand(1, 99);
        }

        // 6. Create User
        $user = User::create([
            'type' => $request->type ?? 'individual',
            'fName' => $formattedFName,
            'mName' => $formattedMName,
            'lName' => $formattedLName,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'phone_num' => $request->phone_num,
            'profile_url_slug' => $customSlug,
            'sex' => $request->sex,
            'age' => $request->age,
        ]);

        // Generate Token
        $token = $user->createToken('auth_token')->plainTextToken;
        $fullUrl = 'https://iTap.qa/' . $customSlug;

        return response()->json([
            'message' => 'User registered successfully',
            'user' => $user,
            'profile_url' => $fullUrl,
            'token' => $token
        ], 201);
    }
}