<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Company;
use App\Models\OtpCode;
use Illuminate\Auth\Events\Verified;
use App\Traits\IssuesCards;

class VerifyOtpController extends Controller
{
    use IssuesCards, \App\Traits\LimitsOtpAttempts;

    public function __invoke(Request $request)
    {
        // 1. Identify User or Company account
        $account = null;
        $columnName = 'user_id'; 

        if ($request->user('sanctum')) {
            $account = $request->user('sanctum');
            if ($account instanceof Company) {
                $columnName = 'company_id';
            }
        } else {
            $request->validate(['email' => 'required|email']);
            
            $account = User::where('email', $request->email)->first();
            if (!$account) {
                $account = Company::where('email', $request->email)->first();
                $columnName = 'company_id';
            }
        }

        if (!$account) {
            return response()->json(['message' => 'User not found.'], 404);
        }

        // 2. Validate request parameters
        $request->validate([
            'otp' => 'required|string',
            'purpose' => 'nullable|string|in:email_verification,reset_password'
        ]);

        $purpose = $request->purpose ?? 'email_verification';

        // Store-review account: fixed code for email verification only (config/itap.php).
        $isTestAccount = $purpose === 'email_verification'
            && \App\Support\ReviewAccount::acceptsVerificationCode($account->email, $request->otp);
        $otpRecord = null;

        if (! $isTestAccount) {
            $throttleKey = $this->otpThrottleKey($columnName, $account->id, $purpose);
            if ($locked = $this->otpLockedOut($throttleKey)) {
                return $locked;
            }

            // Normal Flow: Verify OTP existence and expiration
            $otpRecord = OtpCode::where($columnName, $account->id)
                                ->where('otp_code', $request->otp)
                                ->where('type', $purpose)
                                ->first();

            if (!$otpRecord) {
                $this->recordWrongOtp($throttleKey, $columnName, $account->id, $purpose);

                return response()->json(['message' => 'Invalid verification code.'], 400);
            }

            if ($otpRecord->expires_at < now()) {
                return response()->json(['message' => 'Verification code has expired.'], 400);
            }
        }

        // Handle Password Reset
        if ($purpose === 'reset_password') {
            return response()->json(['message' => 'OTP is valid.'], 200);
        } 

        // Handle Email Verification
        if (!$account->hasVerifiedEmail()) {
            $account->markEmailAsVerified();
            event(new Verified($account));
        }

        // Consume OTP (only if real record exists)
        if ($otpRecord) {
            $otpRecord->delete();
        }

        // Issue Digital Card for Companies (User cards are auto-created by UserObserver on registration)
        if ($account instanceof Company) {
            try {
                if ($account->cards()->doesntExist()) {
                    // Call the new Trait method we created
                    $card = $this->issueCompanyDigitalCard($account, [
                        'theme_id' => 'MODERN',
                    ]);

                    return response()->json([
                        'message' => 'Company verified and master card issued successfully.',
                        'data'    => $card
                    ], 201);
                }

            } catch (\Exception $e) {
                \Log::error('Company card creation after verification failed: '.$e->getMessage());

                return response()->json([
                    'message' => 'Email verified, but company card creation failed.',
                ], 200);
            }
        }

        return response()->json(['message' => 'Email verified successfully.'], 200);
    }
}