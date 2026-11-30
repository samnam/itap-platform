<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use App\Models\User;
use App\Models\Company;
use App\Models\OtpCode;
use Illuminate\Support\Str;

class NewPasswordController extends Controller
{
    use \App\Traits\LimitsOtpAttempts;

    /**
     * Handle an incoming new password request.
     */
    public function store(Request $request): JsonResponse
    {
        // Validate inputs
        $request->validate([
            'email' => ['required', 'email'],
            'otp'   => ['required', 'string'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        // Find account (User or Company)
        $account = User::where('email', $request->email)->first();
        $columnName = 'user_id'; 

        if (!$account) {
            $account = Company::where('email', $request->email)->first();
            $columnName = 'company_id';
        }

        if (!$account) {
            return response()->json(['message' => 'User not found.'], 404);
        }

        // No fixed/test codes here: a password reset always needs the code that was emailed.
        $throttleKey = $this->otpThrottleKey($columnName, $account->id, 'reset_password');
        if ($locked = $this->otpLockedOut($throttleKey)) {
            return $locked;
        }

        $otpRecord = OtpCode::where($columnName, $account->id)
                            ->where('otp_code', $request->otp)
                            ->where('type', 'reset_password')
                            ->first();

        if (!$otpRecord) {
            $this->recordWrongOtp($throttleKey, $columnName, $account->id, 'reset_password');

            return response()->json(['message' => 'Invalid OTP code.'], 400);
        }

        if ($otpRecord->expires_at < now()) {
            return response()->json(['message' => 'OTP code has expired.'], 400);
        }

        // Update password
        $account->forceFill([
            'password' => Hash::make($request->password),
            'remember_token' => Str::random(60),
        ])->save();

        // Delete consumed OTP and sign out every existing session (a reset often means the
        // account may be compromised).
        $otpRecord->delete();
        $account->tokens()->delete();

        return response()->json(['message' => 'Password has been reset successfully.']);
    }
}