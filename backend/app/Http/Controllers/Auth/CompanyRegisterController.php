<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Company;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse; 
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Support\Str;

class CompanyRegisterController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255'], 
            'password' => ['required', \Illuminate\Validation\Rules\Password::defaults()],
            
            'website' => ['nullable', 'string', 'max:255'],
            'main_reason' => ['nullable', 'string'],
            'booked_date' => ['nullable', 'date'],
            
            'employees_size' => ['nullable', 'string'],
            
            'industry'    => ['nullable', 'string', 'max:255'],
            'phone_num'   => ['nullable', 'string', 'max:255'],
            'address'     => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        // 2. Check Existing User (Individual)
        $existingUser = User::where('email', $request->email)->first();

        if ($existingUser && $existingUser->hasVerifiedEmail()) {
            return response()->json([
                'message' => 'The email has already been taken as Individual.',
                'errors' => ['email' => ['The email has already been taken as Individual.']]
            ], 422);
        }

        // Please dont Remove (Google store Testing account)
        if (\App\Support\ReviewAccount::is($request->email)) {
            Company::where('email', $request->email)->delete();
        }
        
        // 3. Check Existing Company
        $existingCompany = Company::where('email', $request->email)->first();
        $formattedName = ucfirst(strtolower(trim($request->name))); 
        
        if ($existingCompany) {
            if ($existingCompany->hasVerifiedEmail()) {
                return response()->json([
                    'message' => 'The email has already been taken.',
                    'errors' => ['email' => ['The email has already been taken.']]
                ], 422);
            }

            // Generate Slug for existing (unverified) company
            // بنبعت الـ ID عشان يستثني الشركة دي وهو بيعمل بحث (لو الاسم متغيرش)
            $slug = $this->generateUniqueSlug($formattedName, $existingCompany->id);

            $existingCompany->update([
                'name' => $formattedName,
                'slug' => $slug, 
                'website' => $request->website,
                'password' => Hash::make($request->password),
            ]);

            $token = $existingCompany->createToken('auth_token')->plainTextToken;

            return response()->json([
                'message' => 'Company already exists but not verified. New OTP sent.',
                'company' => $existingCompany,
                'token' => $token
            ], 200);
        }

        // 4. Create New Company
        
        $slug = $this->generateUniqueSlug($formattedName);
        
        $company = Company::create([
            'name'           => $formattedName,
            'slug'           => $slug, 
            'email'          => $request->email,
            'website'        => $request->website,
            'password'       => Hash::make($request->password),
            'employees_size' => $request->employees_size,
            'main_reason'    => $request->main_reason,
            'booked_date'    => $request->booked_date,
            'industry'       => $request->industry,       
            'phone_num'      => $request->phone_num,       
            'address'        => $request->address,       
            'description'    => $request->description,                       
        ]);

        $token = $company->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Company registered successfully',
            'company' => $company,
            'token' => $token
        ], 201);
    }

    /**
     * Helper to generate a unique slug (Arabic Support + Optimized)
     */
    private function generateUniqueSlug($name, $companyId = null)
    {
        // 1. Generate initial slug (Supports Arabic)
        $slug = Str::slug($name);
        
        if (empty($slug)) {
            $slug = preg_replace('/\s+/u', '-', trim($name));
        }

        if (empty($slug)) {
            $slug = 'company-' . Str::random(6);
        }

        // 2. Check for similar slugs efficiently
        $similarSlugs = Company::where('slug', 'REGEXP', "^{$slug}(-[0-9]+)?$")
            ->when($companyId, function ($q) use ($companyId) {
                return $q->where('id', '!=', $companyId);
            })
            ->pluck('slug');

        if ($similarSlugs->isEmpty()) {
            return $slug;
        }

        // 3. Calculate next number
        $maxNumber = $similarSlugs->map(function ($existingSlug) use ($slug) {
            $number = str_replace($slug . '-', '', $existingSlug);
            return is_numeric($number) ? (int)$number : 0;
        })->max();

        return $slug . '-' . ($maxNumber + 1);
    }
}