<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserMetadata;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class UserMetadataController extends Controller
{
    /**
     * Store a new metadata record for the authenticated user.
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return response()->json(['message' => 'Metadata can only be stored for user accounts'], 403);
        }

        $validated = $request->validate([
            'device_name' => ['nullable', 'string', 'max:65535'],
            'app_version' => ['nullable', 'string', 'max:65535'],
        ]);

        $record = UserMetadata::updateOrCreate(
            ['user_id' => $user->id],
            [
                'device_name' => $validated['device_name'] ?? null,
                'app_version' => $validated['app_version'] ?? null,
            ]
        );

        return response()->json($record, 201);
    }
}
