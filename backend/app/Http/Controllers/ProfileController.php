<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Card;
use App\Models\Company;
use App\Models\UserLocation;
use App\Models\UserStatistic;
use App\Services\AnalyticsService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str; 
use Illuminate\Validation\Rules;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

use App\Http\Controllers\Controller;

class ProfileController extends Controller
{

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        // Company Logic (Return immediately)
        if ($user instanceof Company) {
            $companyData = $user->toArray();

            // Resolve Image URL
            if ($user->profile_image) {
                $companyData['profile_image'] = Str::startsWith($user->profile_image, ['http', 'https'])
                    ? $user->profile_image
                    : asset('storage/' . $user->profile_image);
            }

            $companyData['account_type'] = 'company';
            return response()->json($companyData);
        }

        // User/Employee Logic
        $user->load(['employee.company.settings', 'employee.department']);
        
        $userData = $user->toArray();

        // Resolve Image URL
        if ($user->profile_image) {
            $userData['profile_image'] = Str::startsWith($user->profile_image, ['http', 'https'])
                ? $user->profile_image
                : asset('storage/' . $user->profile_image);
        }

        // Resolve Video URL
        if ($user->profile_video) {
            $userData['profile_video'] = Str::startsWith($user->profile_video, ['http', 'https'])
                ? $user->profile_video
                : asset('storage/' . $user->profile_video);
        }

        // Flatten Employee Data (The Fix)
        if ($user->employee) {
            $userData['account_type'] = 'employee';

            // A. Move nested relationships to top level
            $userData['company_info']    = $user->employee->company;
            $userData['department_info'] = $user->employee->department;

            // B. Move specific employee details to top level
            $userData['position']   = $user->employee->position;
            $userData['role']       = $user->employee->role;
            $userData['is_primary'] = $user->employee->is_primary;
            // $userData['status']  = $user->employee->status; // If you want status from employee table

            // C. Include company QR config (merged with defaults)
            $settings = $user->employee->company?->settings;
            $userData['qr_config'] = $settings
                ? $settings->getMergedQrConfig()
                : \App\Models\CompanySetting::defaultQrConfig();

            // D. Remove the nested 'employee' object to prevent duplication
            unset($userData['employee']); 

        } else {
            $userData['account_type']    = 'individual';
            $userData['company_info']    = null;
            $userData['department_info'] = null;
            $userData['qr_config']       = null;

            // Ensure employee key is removed if it exists as null
            unset($userData['employee']);
        }

        return response()->json($userData);
    }

    // 1. Show Public Profile (Existing method)

    public function showBySlug(Request $request, $slug, AnalyticsService $analytics)
    {
        // 1. Find User or Company (Using generic name $account)
        $account = User::where('profile_url_slug', $slug)->first() 
                ?? Company::where('slug', $slug)
                ->with([
                    'settings',
                    'services',
                    'locations',
                    'certifications',
                    'media',
                    'businessHours',
                    'employees' => function($q) {
                        $q->where('status', 'active')->with('user:id,fName,lName,position,profile_image');
                    }
                ])
                ->first();

        if (!$account) {
            return response()->json(['message' => 'Profile not found'], 404);
        }

        // 2. Prepare Dynamic Query
        $ownerColumn = ($account instanceof \App\Models\Company) ? 'company_id' : 'user_id';

        $query = Card::where($ownerColumn, $account->id)
            ->with([
                'nfcTag', 
                'links' => function($q) {
                    $q->orderBy('order', 'asc')->with('type');
                }
            ]);

        // Specific constraint for Companies (User ID must be null)
        if ($account instanceof \App\Models\Company) {
            $query->whereNull('user_id');
        }

        // 3. Smart Retrieval (Get Primary OR Latest in one shot)
        $card = $query->orderBy('is_primary', 'desc')
                      ->latest()
                      ->first();

        if (!$card) {
            return response()->json(['message' => 'No active cards found'], 404);
        }

        // 4. Check Card Status
        if (in_array($card->status, \App\Models\Card::INACTIVE_STATUSES, true)) {
            return response()->json(['message' => "This card is {$card->status}"], 403);
        }

        // 5. Record Analytics
        $analytics->recordVisit($card, $request);
        
        // Ensure statistics relation exists on both models
        if (method_exists($account, 'statistics')) {
             $account->statistics()->firstOrCreate([])->increment('taps_count');
        }

        // 6. Resolve Card Image URL
        if ($card->profile_image) {
            $card->profile_image = Str::startsWith($card->profile_image, ['http', 'https'])
                ? $card->profile_image
                : asset('storage/' . $card->profile_image);
        }
        
        // Clean up links structure (Optional)
        $card->links->each(function ($link) {
            if ($link->type) {
                $link->base_url = $link->type->base_url;
                $link->icon_url = $link->type->icon_url; 
                $link->unsetRelation('type');
            }
        });

        return response()->json($card);
    }



    // 2. Upload Profile Image (New Method ðŸ†•)
    /**
     * 2. UPLOAD PROFILE IMAGE
     * Uploads a new profile image and deletes the old one.
     */
    public function uploadImage(Request $request): JsonResponse
    {
        // A. Validation
        // Localization will happen automatically based on your middleware
        $request->validate([
            'image' => ['required', 'image', 'mimes:jpeg,png,jpg,gif', 'max:2048'], // Max 2MB
        ]);

        $user = $request->user();

        // B. Handle File Upload
        if ($request->hasFile('image')) {
            $disk = Storage::disk('public');
            $folder = 'avatars';

            // SECURITY FIX: Ensure the directory exists to prevent "No such file" errors
            if (!$disk->exists($folder)) {
                $disk->makeDirectory($folder);
            }

            // 1. Store new image (old image is automatically deleted by the User model trait)
            // This saves it to: storage/app/public/avatars
            $path = $request->file('image')->store($folder, 'public');

            // 3. Update User Record
            $user->update([
                'profile_image' => $path
            ]);

            // 4. Generate Full URL for response
            // This ensures the frontend gets a clickable link immediately
            $fullUrl = asset('storage/' . $path);

            return response()->json([
                'message' => 'Image uploaded successfully',
                'data' => [
                    'image_url' => $fullUrl,
                    'path' => $path
                ]
            ]);
        }

        return response()->json(['message' => 'No image uploaded'], 400);
    }

    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        // 1. Validation
        $validated = $request->validate([
            'fName'            => ['sometimes', 'string', 'max:255'],
            'mName'            => ['sometimes', 'nullable', 'string', 'max:255'],
            'lName'            => ['sometimes', 'nullable','string', 'max:255'],
            'email'            => ['sometimes', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'phone_num'        => ['sometimes', 'string', 'max:20'],
            'position'         => ['sometimes', 'nullable', 'string', 'max:255'],
            'bio'              => ['sometimes', 'nullable', 'string', 'max:1000'],
            'profile_language' => ['sometimes', 'nullable', 'string', 'max:10'],
            // A file must be a real image; any non-file value (e.g. the current URL echoed back) is ignored below.
            'profile_image'    => $request->hasFile('profile_image') ? ['image', 'mimes:jpeg,jpg,png,webp,gif', 'max:2048'] : ['sometimes', 'nullable'],
            'password'         => ['sometimes', 'string', 'min:8'],
            'current_password' => ['required_with:password', 'string'],
            'sex'              => ['sometimes', 'nullable', 'string'],
            'age'              => ['sometimes', 'nullable'],
            'company_name'     => ['sometimes', 'nullable', 'string'],
        ]);

        // 2. Image Upload Logic (old image is automatically deleted by the User model trait on update)
        if ($request->hasFile('profile_image')) {
            $path = $request->file('profile_image')->store('avatars', 'public');
            $validated['profile_image'] = $path;
        }
        else {
            unset($validated['profile_image']);
        }

        // 3. Password Verification Logic
        if (isset($validated['password'])) {
            if (!Hash::check($request->current_password, $user->password)) {
                return response()->json([
                    'message' => 'The provided current password does not match our records.'
                ], 422);
            }
            $validated['password'] = Hash::make($validated['password']);
        }
        
        unset($validated['current_password']);

        // 4. Name Formatting
        if (isset($validated['fName'])) {
            $validated['fName'] = ucfirst(strtolower(trim($validated['fName'])));
        }

        if (array_key_exists('mName', $validated)) {
            $validated['mName'] = $validated['mName'] ? ucfirst(strtolower(trim($validated['mName']))) : null;
        }

        if (isset($validated['lName'])) {
            $validated['lName'] = ucfirst(strtolower(trim($validated['lName'])));
        }

        // ---------------------------------------------------------
        // 5. SLUG REGENERATION LOGIC (ADDED HERE)
        // ---------------------------------------------------------
        // Check if any field affecting the slug is present in the request
        $slugFields = ['fName', 'mName', 'lName', 'phone_num'];
        $shouldUpdateSlug = false;

        foreach ($slugFields as $field) {
            if (array_key_exists($field, $validated)) {
                $shouldUpdateSlug = true;
                break;
            }
        }

        if ($shouldUpdateSlug) {
            // Use new values if present, otherwise use existing user values
            // Note: We use $validated for names because they are already formatted in Step 4
            $firstName  = isset($validated['fName']) ? $validated['fName'] : $user->fName;
            $middleName = array_key_exists('mName', $validated) ? $validated['mName'] : $user->mName;
            $lastName   = isset($validated['lName']) ? $validated['lName'] : $user->lName;
            $phone      = isset($validated['phone_num']) ? $validated['phone_num'] : $user->phone_num;

            // Generate Slug Parts
            $cleanPhone = preg_replace('/\D/', '', $phone);
            $lastFiveDigits = (strlen($cleanPhone) >= 5) ? substr($cleanPhone, -5) : rand(10000, 99999);
            
            $newSlug = \App\Support\ProfileSlug::base($firstName, $middleName, $lastName) . '-' . $lastFiveDigits;

            // Check Uniqueness (Exclude current user ID)
            if (User::where('profile_url_slug', $newSlug)->where('id', '!=', $user->id)->exists()) {
                $newSlug .= '-' . rand(1, 99);
            }

            // Add to validated array to be updated
            $validated['profile_url_slug'] = $newSlug;
        }
        // ---------------------------------------------------------

        // 6. Execution
        $user->update($validated);

        // Resolve Image URL
        if ($user->profile_image) {
            $user->profile_image = Str::startsWith($user->profile_image, ['http', 'https']) 
                ? $user->profile_image 
                : asset('storage/' . $user->profile_image);
        }

        return response()->json([
            'message' => 'Profile updated successfully',
            'user'    => $user
        ]);
    }


    /**
     * Get all notifications for the user
     */
    public function getNotifications(Request $request): JsonResponse
    {
        $user = $request->user();
        $notifications = $user->notifications()->latest()->paginate(15);

        return response()->json([
            'success' => true,
            'data' => $notifications,
        ]);
    }

    /**
     * Mark a notification as read
     */
    public function markNotificationAsRead(Request $request, $id): JsonResponse
    {
        $user = $request->user();
        $notification = $user->notifications()->findOrFail($id);
        $notification->markAsRead();

        return response()->json([
            'success' => true,
            'message' => 'Notification marked as read',
        ]);
    }

    /**
     * Mark all notifications as read
     */
    public function markAllNotificationsAsRead(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->unreadNotifications->markAsRead();

        return response()->json([
            'success' => true,
            'message' => 'All notifications marked as read',
        ]);
    }

    public function destroy(Request $request): JsonResponse
    {
        // 1. Get User from Token
        $user = $request->user();

        // 2. Revoke all tokens so they are logged out immediately
        $user->tokens()->delete();

        // 3. Delete the user (User::boot deleting event handles:
        //    - Nullifying NfcInventory records
        //    - Force-deleting cards with image cleanup)
        $user->delete();

        return response()->json(['message' => 'Account deleted successfully']);
    }

    /**
     * Update FCM Token for the user
     */
    public function updateFcmToken(Request $request): JsonResponse
    {
        $request->validate([
            'fcm_token' => ['required', 'string'],
        ]);

        $user = $request->user();
        $user->update(['fcm_token' => $request->fcm_token]);

        return response()->json([
            'success' => true,
            'message' => 'FCM token updated successfully',
        ]);
    }

    /**
     * Update employee's last known location (for lead backfill when coordinates are missing).
     * Only User (employees) can update; Company accounts cannot.
     */
    public function updateLocation(Request $request): JsonResponse
    {
        if ($request->user() instanceof Company) {
            return response()->json(['message' => 'Company accounts cannot update location.'], 403);
        }

        $request->validate([
            'latitude'  => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        UserLocation::updateOrCreate(
            ['user_id' => $request->user()->id],
            [
                'latitude'  => $request->latitude,
                'longitude' => $request->longitude,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Location updated successfully',
        ]);
    }

    /**
     * Display the SEO-friendly profile page.
     * This method fetches user data and passes it to the view for Open Graph tags.
     */

    public function showMetadata($slug)
{
    $user = User::where('profile_url_slug', $slug)->firstOrFail();

    $title = $user->fName . " " . $user->lName . " | " . ($user->position ?? 'Digital Profile');
    $description = $user->bio ?? "Check out my digital business card.";

    // 3. Image Logic (Force Backend Domain)
    if ($user->profile_image) {
        if (Str::startsWith($user->profile_image, ['http', 'https'])) {
            $image = $user->profile_image;
        } else {
            // Hardcode backend URL for storage
            $image = 'https://app.itap.qa/storage/' . $user->profile_image;
        }
    } else {
        $image = 'https://app.itap.qa/images/default-avatar.png';
    }

    // 4. Redirect Logic (Send Human to Frontend)
    // لاحظ إننا هنا بنبعت الـ redirectUrl صراحة لدومين الـ admin
    $redirectUrl = "https://admin.itap.qa/{$user->profile_url_slug}";

    return view('seo_profile', compact('title', 'description', 'image', 'user', 'redirectUrl'));
}

}