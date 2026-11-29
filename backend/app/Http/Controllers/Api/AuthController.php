<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class AuthController extends Controller
{
    /** POST /api/login -> {message, account_type, data, token} (legacy shape). */
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $key = 'login:'.strtolower($credentials['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 10)) {
            return response()->json(['message' => 'Too many login attempts. Please try again later.'], 429);
        }

        $user = User::where('email', $credentials['email'])->first();
        if (! $user || ! $user->password || ! Hash::check($credentials['password'], $user->password)) {
            RateLimiter::hit($key, 300);

            return response()->json(['message' => 'Invalid credentials'], 401);
        }
        RateLimiter::clear($key);

        $token = $user->createToken($request->input('device_name', 'web'))->plainTextToken;

        return response()->json([
            'message' => 'Login successful',
            // Assumption: login reports the user's role type (super_admin/company/employee/individual);
            // the dashboard routes on it. Confirm against the legacy route list.
            'account_type' => $user->type,
            'data' => $user->toArray(),
            'token' => $token,
        ]);
    }

    /** POST /api/logout: revokes the current token only. */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Logged out successfully']);
    }

    /** GET /api/user: the user row plus account_type, company_info, department_info, qr_config. */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $employee = $user->employee()->with(['company', 'department'])->first();
        $company = $user->ownedCompany ?? $employee?->company;

        return response()->json($user->toArray() + [
            'account_type' => $user->account_type,
            'company_info' => $company?->toArray(),
            'department_info' => $employee?->department?->toArray(),
            'qr_config' => null, // TODO: company QR settings once /company/settings/qr-config is built
        ]);
    }
}
