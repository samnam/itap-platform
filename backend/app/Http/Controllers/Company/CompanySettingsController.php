<?php

namespace App\Http\Controllers\Company;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\Company;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use App\Http\Controllers\Controller;

class CompanySettingsController extends Controller
{
    /**
     * Show Company Settings
     */
    public function show(Request $request): JsonResponse
    {
        $company = $this->currentCompany($request);
        
        // Get existing settings or create empty record
        $settings = $company->settings()->firstOrCreate([]);

        return response()->json([
            'settings' => $settings,
            'slug'     => $company->slug, // Slug comes from Company model, not settings
        ]);
    }

    /**
     * Update all profile settings (Stats, Integrations, SEO, Slug)
     */
    public function update(Request $request): JsonResponse
    {
        $company = $this->currentCompany($request);

        $request->validate([
            // 1. Statistics (JSON Array)
            'statistics'         => 'nullable|array',
            'statistics.*.label' => 'required|string|max:50',
            'statistics.*.value' => 'required|string|max:50',

            // 2. Integration Settings
            'google_business_enabled' => 'boolean',
            'google_business_api_key' => 'nullable|string',
            'linkedin_enabled'        => 'boolean',
            'webhook_url'             => 'nullable|url',

            // 3. SEO & Metadata
            'meta_title'       => 'nullable|string|max:60',
            'meta_description' => 'nullable|string|max:160',
            'keywords'         => 'nullable|string',

            // 4. Slug (Optional: If provided, check uniqueness. If not, we generate it)
            'slug' => [
                'nullable', 
                'string', 
                'alpha_dash', 
                Rule::unique('companies', 'slug')->ignore($company->id)
            ],
        ]);

        DB::transaction(function () use ($request, $company) {
            
            // --- Auto Slug Logic ---
            $slugToSave = $company->slug;

            if ($request->filled('slug')) {
                // Case 1: User provided a custom slug
                $slugToSave = $request->slug;
            } elseif (empty($company->slug)) {
                // Case 2: Slug is empty and user didn't provide one -> Generate from Name
                $slugToSave = $this->generateUniqueSlug($company->name, $company->id);
            }
            
            // Update Company Table if slug changed
            if ($slugToSave !== $company->slug) {
                $company->update(['slug' => $slugToSave]);
            }

            // --- Update Settings Table ---
            $company->settings()->updateOrCreate(
                ['company_id' => $company->id],
                [
                    // Statistics
                    'statistics'              => $request->statistics,

                    // Integrations
                    'google_business_enabled' => $request->google_business_enabled,
                    // Write-only: keep the stored key unless a new one is entered (or remove_google_business_api_key is sent).
                    'google_business_api_key' => $request->filled('google_business_api_key')
                        ? $request->google_business_api_key
                        : ($request->boolean('remove_google_business_api_key') ? null : $company->settings()->value('google_business_api_key')),
                    'linkedin_enabled'        => $request->linkedin_enabled,
                    'webhook_url'             => $request->webhook_url,

                    // SEO
                    'meta_title'              => $request->meta_title,
                    'meta_description'        => $request->meta_description,
                    'keywords'                => $request->keywords,
                ]
            );
        });

        return response()->json([
            'message' => 'Company profile settings updated successfully',
            'data' => [
                'settings' => $company->settings,
                'slug'     => $company->fresh()->slug
            ]
        ]);
    }

    /**
     * Update Company Branding (Logo, Colors, Fonts).
     */
    public function updateBranding(Request $request): JsonResponse
    {
        $company = $this->currentCompany($request);

        $request->validate([
            'logo'            => 'nullable|image|max:5120', // Max 5MB
            'template'        => 'nullable|string|in:classic,modern,minimalist,bold,professional',
            'primary_color'   => 'nullable|string|regex:/^#[a-fA-F0-9]{6}$/',
            'secondary_color' => 'nullable|string|regex:/^#[a-fA-F0-9]{6}$/',
            'font'            => 'nullable|string',
        ]);

        DB::transaction(function () use ($request, $company) {
            
            // 1. Handle Logo Upload (Companies Table)
            // Old logo is automatically deleted by the Company model trait on update
            if ($request->hasFile('logo')) {
                $path = $request->file('logo')->store('companies/logos', 'public');
                $company->update(['logo' => $path]);
            }

            // 2. Update Styling (CompanySettings Table)
            $company->settings()->updateOrCreate(
                ['company_id' => $company->id],
                [
                    'template'        => $request->template,
                    'primary_color'   => $request->primary_color,
                    'secondary_color' => $request->secondary_color,
                    'font'            => $request->font,
                ]
            );
        });

        return response()->json([
            'message' => 'Branding updated successfully',
            'data' => [
                'logo_url' => $company->fresh()->logo_url,
                'settings' => $company->settings
            ]
        ]);
    }

    /**
     * Show Branding Data Only (Logo + Colors + Fonts).
     */
    public function showBranding(Request $request): JsonResponse
    {
        $company = $this->currentCompany($request);
        
        // Get settings (create default if missing to avoid null errors)
        $settings = $company->settings()->firstOrCreate([]);

        return response()->json([
            'message' => 'Branding data retrieved successfully',
            'data' => [
                // 1. Logo (From Companies Table)
                'logo_url' => $company->logo_url, 

                // 2. Styling Settings (From CompanySettings Table)
                'branding' => [
                    'template'        => $settings->template ?? 'classic',
                    'primary_color'   => $settings->primary_color ?? '#000000',
                    'secondary_color' => $settings->secondary_color ?? '#000000',
                    'font'            => $settings->font ?? 'Inter',
                ]
            ]
        ]);
    }

    /**
     * Helper to generate a unique slug
     */
    private function generateUniqueSlug($name, $companyId)
    {
        $slug = Str::slug($name);
        
        // Fallback for empty slugs (e.g. special chars)
        if (empty($slug)) {
            $slug = 'company-' . Str::random(6);
        }

        $originalSlug = $slug;
        $count = 1;

        // Loop to ensure uniqueness
        while (Company::where('slug', $slug)->where('id', '!=', $companyId)->exists()) {
            $slug = $originalSlug . '-' . $count;
            $count++;
        }

        return $slug;
    }
}