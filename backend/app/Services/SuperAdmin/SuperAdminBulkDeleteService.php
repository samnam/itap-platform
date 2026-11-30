<?php

namespace App\Services\SuperAdmin;

use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SuperAdminBulkDeleteService
{
    public function bulkDeleteUsers(Request $request): JsonResponse
    {
        $request->validate([
            'ids'     => ['required', 'array', 'min:1', 'max:500'],
            'ids.*'   => ['required', 'integer'],
            'id_kind' => ['nullable', 'string', 'in:user,employee'],
        ]);

        $ids = $request->input('ids');
        $idKind = $request->input('id_kind');
        $idKind = is_string($idKind) ? $idKind : null;
        $deleted = 0;
        $failures = [];
        $deletedUserIds = [];

        foreach ($ids as $id) {
            $user = $this->resolveUserForBulkDelete((int) $id, $idKind);

            if (!$user) {
                $failures[] = [
                    'id'     => $id,
                    'reason' => 'User not found',
                ];
                continue;
            }

            if (in_array($user->id, $deletedUserIds, true)) {
                continue;
            }

            // Super admin accounts (including your own) can't be removed in bulk.
            if ($user->type === 'super_admin') {
                $failures[] = [
                    'id'     => $id,
                    'email'  => $user->email,
                    'reason' => 'Super admin accounts cannot be bulk deleted',
                ];
                continue;
            }

            try {
                $user->tokens()->delete();
                $user->delete();
                $deletedUserIds[] = $user->id;
                $deleted++;
            } catch (\Throwable $e) {
                $failures[] = [
                    'id'     => $id,
                    'email'  => $user->email ?? null,
                    'reason' => $e->getMessage(),
                ];
            }
        }

        return $this->buildBulkDeleteResponse(
            $failures,
            $deleted,
            'users',
            fn (array $f): string => $f['email'] ?? ('ID ' . $f['id'])
        );
    }

    public function bulkDeleteCompanies(Request $request): JsonResponse
    {
        $request->validate([
            'ids'   => ['required', 'array', 'min:1'],
            'ids.*' => ['required', 'integer'],
        ]);

        $ids = $request->input('ids');
        $deleted = 0;
        $failures = [];

        foreach ($ids as $id) {
            $company = Company::find($id);

            if (!$company) {
                $failures[] = [
                    'id'     => $id,
                    'reason' => 'Company not found',
                ];
                continue;
            }

            try {
                $company->delete();
                $deleted++;
            } catch (\Throwable $e) {
                $failures[] = [
                    'id'     => $id,
                    'name'   => $company->name ?? null,
                    'reason' => $e->getMessage(),
                ];
            }
        }

        return $this->buildBulkDeleteResponse(
            $failures,
            $deleted,
            'companies',
            fn (array $f): string => $f['name'] ?? ('ID ' . $f['id'])
        );
    }

    /**
     * @param list<array<string, mixed>> $failures
     * @param callable(array): string      $labelFromFailure
     */
    private function buildBulkDeleteResponse(
        array $failures,
        int $deleted,
        string $entityPlural,
        callable $labelFromFailure,
    ): JsonResponse {
        if ($failures === []) {
            return response()->json([
                'message'       => "All {$deleted} {$entityPlural} deleted successfully.",
                'deleted_count' => $deleted,
            ]);
        }

        $grouped = [];
        foreach ($failures as $f) {
            $reason = (string) $f['reason'];
            $grouped[$reason][] = $labelFromFailure($f);
        }

        $parts = [];
        foreach ($grouped as $reason => $labels) {
            $parts[] = $reason . ': ' . implode(', ', $labels);
        }

        $detailMessage = implode('. ', $parts);
        $deletedWord = $deleted === 0
            ? 'No ' . $entityPlural . ' were'
            : ($deleted === 1 ? "1 {$entityPlural} was" : "{$deleted} {$entityPlural} were");

        return response()->json([
            'message'       => "{$detailMessage}. {$deletedWord} deleted.",
            'errors'        => $failures,
            'deleted_count' => $deleted,
        ], $deleted === 0 ? 422 : 207);
    }

    /**
     * Resolves which User row to delete for a bulk-delete id.
     *
     * Without id_kind, employee rows win when employees.id matches, then users.id.
     * That matches super-admin employee grids (id = employees.id) even when a
     * different users.id shares the same integer (auto-increment collision).
     *
     * id_kind=user    — only users.id
     * id_kind=employee — only employees.id → that row's user
     */
    private function resolveUserForBulkDelete(int $id, ?string $idKind): ?User
    {
        if ($idKind === 'user') {
            return User::query()->find($id);
        }

        if ($idKind === 'employee') {
            $employee = Employee::query()->find($id);

            return $employee === null ? null : User::query()->find($employee->user_id);
        }

        $employee = Employee::query()->find($id);
        if ($employee !== null) {
            return User::query()->find($employee->user_id);
        }

        return User::query()->find($id);
    }
}
