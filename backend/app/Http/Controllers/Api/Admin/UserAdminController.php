<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UserAdminController extends Controller
{
    /**
     * POST /api/admin/users/bulk-delete {ids: int[], id_kind: "user"|"employee"}
     * Returns {message, deleted_count}; 207 when only some were deleted.
     */
    public function bulkDelete(Request $request): JsonResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:500'],
            'ids.*' => ['integer'],
            'id_kind' => ['nullable', 'in:user,employee'],
        ]);

        $userIds = ($data['id_kind'] ?? 'user') === 'employee'
            ? Employee::whereIn('id', $data['ids'])->pluck('user_id')->all()
            : $data['ids'];

        // Never delete super admins or the caller through a bulk action.
        $deletable = User::whereIn('id', $userIds)
            ->where('type', '!=', User::TYPE_SUPER_ADMIN)
            ->where('id', '!=', $request->user()->id)
            ->pluck('id');

        $deleted = DB::transaction(fn () => User::whereIn('id', $deletable)->get()->each->delete()->count());
        $skipped = count($data['ids']) - $deleted;

        return response()->json([
            'message' => $skipped ? "Deleted $deleted user(s); $skipped could not be deleted." : "Deleted $deleted user(s).",
            'deleted_count' => $deleted,
        ], $skipped && $deleted ? 207 : ($deleted ? 200 : 422));
    }

    /** POST /api/admin/companies/bulk-delete {ids: int[]} */
    public function bulkDeleteCompanies(Request $request): JsonResponse
    {
        $data = $request->validate(['ids' => ['required', 'array', 'min:1', 'max:200'], 'ids.*' => ['integer']]);

        $deleted = DB::transaction(fn () => Company::whereIn('id', $data['ids'])->get()->each->delete()->count());

        return response()->json(['message' => "Deleted $deleted compan".($deleted === 1 ? 'y' : 'ies').'.', 'deleted_count' => $deleted], $deleted ? 200 : 422);
    }
}
