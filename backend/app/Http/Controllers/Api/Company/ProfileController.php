<?php

namespace App\Http\Controllers\Api\Company;

use App\Models\Company;
use App\Support\Storage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProfileController extends CompanyController
{
    /** PUT /api/company/profile/info */
    public function update(Request $request): JsonResponse
    {
        $company = $this->company($request);
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'industry' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('companies', 'email')->ignore($company->id)],
            'phone_num' => ['nullable', 'string', 'max:32'],
            'address' => ['nullable', 'string', 'max:1000'],
            'description' => ['nullable', 'string', 'max:5000'],
            'website' => ['nullable', 'url', 'max:255'],
            'employees_size' => ['nullable', 'string', 'max:32'],
        ]);

        $company->update($data);

        return response()->json(['success' => true, 'message' => 'Company profile updated', 'data' => $company->fresh()]);
    }

    /**
     * GET /api/company/{slug} (public): what the company profile page (/co/{slug}) renders.
     * Only public fields; no owner, employee emails or settings internals.
     */
    public function show(string $slug): JsonResponse
    {
        $company = Company::where('slug', $slug)->firstOrFail();
        $settings = $company->settingsOrDefault();

        $team = $company->employees()->where('status', 'active')->with('user:id,fName,lName,profile_image,profile_url_slug')->get()
            ->map(fn ($e) => [
                'id' => $e->id,
                'name' => trim($e->user->fName.' '.$e->user->lName),
                'position' => $e->position,
                'profile_image' => $e->user->profile_image,
                'slug' => $e->slug ?? $e->user->profile_url_slug,
            ]);

        return response()->json(['success' => true, 'data' => [
            'id' => $company->id,
            'name' => $company->name,
            'slug' => $company->slug,
            'industry' => $company->industry,
            'description' => $company->description,
            'email' => $company->email,
            'phone_num' => $company->phone_num,
            'address' => $company->address,
            'website' => $company->website,
            'employees_size' => $company->employees_size,
            'logo_url' => $company->logo_url,
            'cover_url' => Storage::url($settings->cover),
            'template' => $settings->template,
            'branding' => [
                'template' => $settings->template,
                'primary_color' => $settings->primary_color,
                'secondary_color' => $settings->secondary_color,
                'font' => $settings->font,
            ],
            'locations' => $company->locations,
            'services' => $company->services()->where('is_active', true)->get(),
            'business_hours' => $company->businessHours,
            'team' => $team,
        ]]);
    }
}
