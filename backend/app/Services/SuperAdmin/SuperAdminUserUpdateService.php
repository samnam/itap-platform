<?php

namespace App\Services\SuperAdmin;

use App\Models\Card;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SuperAdminUserUpdateService
{
    public function updateUser(Request $request, int $userId): JsonResponse
    {
        $userFieldRules = [
            'fName'        => ['sometimes', 'nullable', 'string', 'max:255'],
            'mName'        => ['sometimes', 'nullable', 'string', 'max:255'],
            'lName'        => ['sometimes', 'nullable', 'string', 'max:255'],
            'email'        => ['sometimes', 'nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)],
            'phone_num'    => ['sometimes', 'nullable', 'string', 'max:255'],
            'sex'          => ['sometimes', 'nullable', 'string', 'max:255'],
            'age'          => ['sometimes', 'nullable', 'string', 'max:255'],
            'bio'          => ['sometimes', 'nullable', 'string', 'max:1000'],
            'company_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'position'     => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
        $employeeFieldRules = [
            'role'   => ['sometimes', 'nullable', 'string', Rule::in(['admin', 'employee', 'manager', 'subscriber'])],
            'status' => ['sometimes', 'nullable', 'string', Rule::in(['active', 'pending', 'inactive'])],
        ];

        $rules = [];
        foreach (array_merge($userFieldRules, $employeeFieldRules) as $key => $rule) {
            if ($request->has($key)) {
                $rules[$key] = $rule;
            }
        }

        if ($rules === []) {
            return response()->json(['message' => 'No updatable fields provided'], 422);
        }

        $validated = $request->validate($rules);

        return DB::transaction(function () use ($request, $userId, $validated): JsonResponse {
            $user = User::query()->with('employee')->findOrFail($userId);

            $userKeys = [
                'fName',
                'mName',
                'lName',
                'email',
                'phone_num',
                'sex',
                'age',
                'bio',
                'company_name',
                'position',
            ];
            $userUpdates = array_intersect_key($validated, array_flip($userKeys));
            if ($userUpdates !== []) {
                $user->update($userUpdates);
            }

            if ($user->employee !== null) {
                $employeeUpdates = [];
                if ($request->has('position')) {
                    $employeeUpdates['position'] = $request->input('position');
                }
                if (array_key_exists('role', $validated)) {
                    $employeeUpdates['role'] = $validated['role'];
                }
                if (array_key_exists('status', $validated)) {
                    $employeeUpdates['status'] = $validated['status'];
                }
                if ($employeeUpdates !== []) {
                    $user->employee->update($employeeUpdates);
                }
            }

            return response()->json([
                'message' => 'User updated successfully',
                'data'    => $user->fresh(['employee']),
            ]);
        });
    }

    public function updateUserCard(Request $request, int $userId, string $cardId): JsonResponse
    {
        $card = Card::query()
            ->whereKey($cardId)
            ->where('user_id', $userId)
            ->firstOrFail();

        $fieldRuleMap = [
            'full_name'    => ['sometimes', 'nullable', 'string', 'max:255'],
            'bio'          => ['sometimes', 'nullable', 'string', 'max:1000'],
            'position'     => ['sometimes', 'nullable', 'string', 'max:255'],
            'company_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'email'        => ['sometimes', 'nullable', 'email', 'max:255'],
            'phone_num'    => ['sometimes', 'nullable', 'string', 'max:255'],
            'theme_id'     => ['sometimes', 'nullable', 'string', Rule::in(['MODERN', 'CLASSIC'])],
            'color_scheme' => ['sometimes', 'nullable', 'string', Rule::in(['LIGHT', 'DARK'])],
            'cover_image'  => ['sometimes', 'nullable', 'string', 'max:2048'],
            'video_url'    => ['sometimes', 'nullable', 'url'],
            'status'       => ['sometimes', 'nullable', 'string', Rule::in(['ACTIVE', 'FROZEN', 'SUSPENDED', 'BLOCKED'])],
            'is_primary'   => ['sometimes', 'boolean'],
            'settings'     => ['sometimes', 'nullable', 'array'],
        ];

        $rules = [];
        foreach ($fieldRuleMap as $key => $rule) {
            if ($request->has($key)) {
                $rules[$key] = $rule;
            }
        }

        if ($rules === []) {
            return response()->json(['message' => 'No updatable fields provided'], 422);
        }

        $validated = $request->validate($rules);
        $card->update($validated);

        $fresh = $card->fresh([
            'links' => static function ($q): void {
                $q->orderBy('order')->with('type');
            },
        ]);
        $fresh->makeHidden(['animation_error']);

        return response()->json([
            'message' => 'Card updated successfully',
            'data'    => $fresh,
        ]);
    }
}
