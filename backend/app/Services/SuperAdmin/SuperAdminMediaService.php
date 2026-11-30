<?php

namespace App\Services\SuperAdmin;

use App\Models\Card;
use App\Models\Company;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SuperAdminMediaService
{
    public const IMAGE_MIMES = 'jpeg,png,jpg,gif,webp';

    public function updateUserProfileImage(Request $request, User $user): JsonResponse
    {
        $request->validate([
            'image'  => ['nullable', 'image', 'mimes:' . self::IMAGE_MIMES, 'max:5120'],
            'remove' => ['sometimes', 'boolean'],
        ]);

        $remove = $request->boolean('remove');
        $hasFile = $request->hasFile('image');

        if (!$remove && !$hasFile) {
            return response()->json([
                'message' => 'Provide an image file or set remove=true to clear the profile image.',
            ], 422);
        }

        if ($remove && $hasFile) {
            return response()->json([
                'message' => 'Send either remove or image, not both.',
            ], 422);
        }

        if ($remove) {
            $user->update(['profile_image' => null]);

            return response()->json([
                'message' => 'Profile image removed',
                'data'    => [
                    'profile_image'     => null,
                    'profile_image_url' => null,
                ],
            ]);
        }

        $disk = Storage::disk('public');
        if (!$disk->exists('avatars')) {
            $disk->makeDirectory('avatars');
        }
        $path = $request->file('image')->store('avatars', 'public');
        $user->update(['profile_image' => $path]);

        return response()->json([
            'message' => 'Profile image updated',
            'data'    => [
                'profile_image'     => $path,
                'profile_image_url' => asset('storage/' . $path),
            ],
        ]);
    }

    public function updateCompanyLogo(Request $request, Company $company): JsonResponse
    {
        $request->validate([
            'logo'   => ['nullable', 'image', 'mimes:' . self::IMAGE_MIMES, 'max:5120'],
            'remove' => ['sometimes', 'boolean'],
        ]);

        $remove = $request->boolean('remove');
        $hasFile = $request->hasFile('logo');

        if (!$remove && !$hasFile) {
            return response()->json([
                'message' => 'Provide a logo file or set remove=true to clear the logo.',
            ], 422);
        }

        if ($remove && $hasFile) {
            return response()->json([
                'message' => 'Send either remove or logo, not both.',
            ], 422);
        }

        if ($remove) {
            $company->update(['logo' => null]);

            return response()->json([
                'message' => 'Company logo removed',
                'data'    => [
                    'logo'     => null,
                    'logo_url' => null,
                ],
            ]);
        }

        $path = $request->file('logo')->store('companies/logos', 'public');
        $company->update(['logo' => $path]);

        return response()->json([
            'message' => 'Company logo updated',
            'data'    => [
                'logo'     => $path,
                'logo_url' => asset('storage/' . $path),
            ],
        ]);
    }

    public function updateCardImages(Request $request, Card $card): JsonResponse
    {
        $request->validate([
            'profile_image'  => ['nullable', 'image', 'mimes:' . self::IMAGE_MIMES, 'max:5120'],
            'cover_image'    => ['nullable', 'image', 'mimes:' . self::IMAGE_MIMES, 'max:5120'],
            'remove_profile' => ['sometimes', 'boolean'],
            'remove_cover'   => ['sometimes', 'boolean'],
        ]);

        $removeProfile = $request->boolean('remove_profile');
        $removeCover = $request->boolean('remove_cover');
        $fileProfile = $request->hasFile('profile_image');
        $fileCover = $request->hasFile('cover_image');

        if ($removeProfile && $fileProfile) {
            return response()->json(['message' => 'Cannot send remove_profile and profile_image together.'], 422);
        }
        if ($removeCover && $fileCover) {
            return response()->json(['message' => 'Cannot send remove_cover and cover_image together.'], 422);
        }

        if (!$removeProfile && !$removeCover && !$fileProfile && !$fileCover) {
            return response()->json([
                'message' => 'Provide at least one of: profile_image, cover_image, remove_profile, remove_cover.',
            ], 422);
        }

        $updates = [];

        if ($removeProfile) {
            $updates['profile_image'] = null;
        } elseif ($fileProfile) {
            $disk = Storage::disk('public');
            if (!$disk->exists('avatars')) {
                $disk->makeDirectory('avatars');
            }
            $updates['profile_image'] = $request->file('profile_image')->store('avatars', 'public');
        }

        if ($removeCover) {
            $updates['cover_image'] = null;
        } elseif ($fileCover) {
            $disk = Storage::disk('public');
            if (!$disk->exists('covers')) {
                $disk->makeDirectory('covers');
            }
            $updates['cover_image'] = $request->file('cover_image')->store('covers', 'public');
        }

        if ($updates === []) {
            return response()->json(['message' => 'No image changes applied.'], 422);
        }

        $card->update($updates);

        $fresh = $card->fresh();
        $fresh->makeHidden(['animation_error']);

        return response()->json([
            'message' => 'Card images updated',
            'data'    => [
                'id'                => $fresh->id,
                'profile_image'     => $fresh->profile_image,
                'profile_image_url' => $fresh->profile_image_url,
                'cover_image'       => $fresh->cover_image,
                'cover_image_url'   => $this->coverImagePublicUrl($fresh->cover_image),
            ],
        ]);
    }

    private function coverImagePublicUrl(?string $coverImage): ?string
    {
        if ($coverImage === null || $coverImage === '') {
            return null;
        }

        if (str_starts_with($coverImage, 'http://') || str_starts_with($coverImage, 'https://')) {
            return $coverImage;
        }

        return asset('storage/' . $coverImage);
    }
}
