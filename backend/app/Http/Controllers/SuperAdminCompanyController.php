<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

class SuperAdminCompanyController extends Controller
{
    /**
     * Create a new company (email verified immediately). Expects multipart/form-data for the logo file.
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'logo' => ['required', 'image', 'mimes:jpeg,png,jpg,gif,svg,webp', 'max:5120'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255'],
            'password' => ['required', Password::defaults()],
            'industry' => ['nullable', 'string', 'max:255'],
            'phone_num' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:255'],
            'website' => ['nullable', 'url', 'max:255'],
            'employees_size' => ['nullable', 'string', 'max:255'],
        ]);

        $existingUser = User::where('email', $request->email)->first();
        if ($existingUser && $existingUser->hasVerifiedEmail()) {
            return response()->json([
                'message' => 'The email has already been taken as Individual.',
                'errors' => ['email' => ['The email has already been taken as Individual.']],
            ], 422);
        }

        if (Company::where('email', $request->email)->exists()) {
            return response()->json([
                'message' => 'The email has already been taken.',
                'errors' => ['email' => ['The email has already been taken.']],
            ], 422);
        }

        $formattedName = ucfirst(strtolower(trim($request->string('name'))));
        $slug = Company::generateUniqueSlug($formattedName);

        $logoPath = $request->file('logo')->store('companies/logos', 'public');

        $company = Company::create([
            'name' => $formattedName,
            'slug' => $slug,
            'email' => $request->email,
            'password' => $request->password,
            'website' => $request->website,
            'employees_size' => $request->employees_size,
            'industry' => $request->industry,
            'phone_num' => $request->phone_num,
            'address' => $request->address,
            'description' => $request->description,
            'logo' => $logoPath,
        ]);

        $company->markEmailAsVerified();

        return response()->json([
            'message' => 'Company created and verified successfully.',
            'company' => $company->fresh(),
        ], 201);
    }
}
