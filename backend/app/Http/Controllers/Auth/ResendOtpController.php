<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Company;

class ResendOtpController extends Controller
{
    public function __invoke(Request $request)
    {
        $account = null;

        // الحالة 1: لو هو مسجل دخول (معاه Token)
        if ($request->user('sanctum')) {
            $account = $request->user('sanctum');
        } 
        // الحالة 2: لو هو ضيف (Guest) - زي نسيان الباسورد
        else {
            $request->validate(['email' => 'required|email']);
            
            // ندور في الأفراد الأول
            $account = User::where('email', $request->email)->first();
            
            // لو مش موجود، ندور في الشركات
            if (!$account) {
                $account = Company::where('email', $request->email)->first();
            }
        }

        // لو ملقناش حد بالإيميل ده خالص
        if (!$account) {
            return response()->json(['message' => 'User not found.'], 404);
        }

        // لو الحساب مفعل أصلاً
        if ($account->hasVerifiedEmail()) {
            return response()->json(['message' => 'Email already verified.'], 200);
        }

        // إرسال الكود
        $account->sendEmailVerificationNotification();

        return response()->json(['message' => 'Verification code resent successfully.']);
    }
}