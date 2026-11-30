<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Card; 
use App\Services\AnalyticsService; 
use Illuminate\Http\Request; 
use Illuminate\Http\JsonResponse;

class PublicCompanyController extends Controller
{
    public function getBySlug(Request $request, $slug, AnalyticsService $analytics): JsonResponse
    {
        // 1. Fetch Company & Relationships
        $company = Company::where('slug', $slug)
            ->with([
                'settings',
                'services',
                'locations',
                'certifications',
                'media',
                'businessHours',
                'employees' => function($q) {
                    $q->where('status', 'active')
                      ->with('user:id,fName,lName,position,profile_image');
                }
            ])
            ->first();

        if (!$company) {
            return response()->json(['message' => 'Company Not Found!'], 404);
        }

        // =========================================================
        // ANALYTICS LOGIC
        // =========================================================
        
        // Find Company Master Card (Linked to Company, No User)
        $card = Card::where('company_id', $company->id)
            ->whereNull('user_id') 
            ->orderBy('is_primary', 'desc')
            ->latest()
            ->first();

        // Record Visit if Card exists and is active
        if ($card && !in_array($card->status, \App\Models\Card::INACTIVE_STATUSES, true)) {
            
            // Record analytics event
            $analytics->recordVisit($card, $request);

            // Increment simple counter in Company Statistics
            if (method_exists($company, 'statistics')) {
                $company->statistics()->firstOrCreate([])->increment('taps_count');
            }
        }
        // =========================================================

        // Group Media by Type
        $media = $company->media->groupBy('type');

        return response()->json([
            'status' => true,
            'data' => [
                'id'          => $company->id,
                'name'        => $company->name,
                'slug'        => $company->slug,
                'logo_url'    => $company->logo_url,
                'about'       => $company->description,

                // Branding
                'branding' => [
                    'template'        => $company->settings->template ?? 'classic',
                    'primary_color'   => $company->settings->primary_color ?? '#000000',
                    'secondary_color' => $company->settings->secondary_color ?? '#000000',
                    'font'            => $company->settings->font ?? 'Inter',
                ],

                // Contact Info
                'contact' => [
                    'email'   => $company->email,
                    'phone'   => $company->phone_num,
                    'website' => $company->website,
                    'address' => $company->address,
                    'linkedin_enabled'        => (bool) ($company->settings->linkedin_enabled ?? false),
                    'google_business_enabled' => (bool) ($company->settings->google_business_enabled ?? false),
                ],

                // Business Hours
                'business_hours' => collect($company->businessHours)->map(function($hour) {
                    return [
                        'day'        => $hour->day,
                        'is_closed'  => $hour->is_closed,
                        'start_time' => $hour->start_time ? date('g:i A', strtotime($hour->start_time)) : null,
                        'end_time'   => $hour->end_time ? date('g:i A', strtotime($hour->end_time)) : null,
                    ];
                }),

                // Gallery (Photos)
                'gallery' => $media->get('photo', collect())->map(function($item) {
                    return ['id' => $item->id, 'url' => $item->url];
                }),

                // Videos
                'videos' => $media->get('video', collect())->map(function($item) {
                    return ['id' => $item->id, 'url' => $item->url];
                }),

                // Documents
                'documents' => $media->get('document', collect())->map(function($item) {
                    return [
                        'id'   => $item->id,
                        'name' => $item->file_name,
                        'url'  => $item->url,
                        'size' => $item->file_size
                    ];
                }),

                'services'       => $company->services,
                'locations'      => $company->locations,
                'certifications' => $company->certifications,
                
                'employees_size'  => $company->employees_size,
                // // Team Members
                // 'team' => $company->employees->map(function($emp) {
                //     if (!$emp->user) return null;
                //     return [
                //         'id'       => $emp->id,
                //         'name'     => trim($emp->user->fName . ' ' . $emp->user->lName),
                //         'position' => $emp->position,
                //         'image'    => $emp->user->profile_image 
                //                         ? asset('storage/' . $emp->user->profile_image) 
                //                         : null,
                //     ];
                // })->filter()->values(), // Remove nulls and re-index

                // SEO Metadata
                'meta' => [
                    'title'       => $company->settings->meta_title ?? $company->name,
                    'description' => $company->settings->meta_description,
                    'keywords'    => $company->settings->keywords,
                ]
            ]
        ]);
    }
}