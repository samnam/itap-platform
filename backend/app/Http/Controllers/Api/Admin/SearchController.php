<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    /** GET /api/admin/search?type=individuals|companies|employees|review&search=&page=&per_page= */
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'type' => ['nullable', 'in:individuals,companies,employees,review'],
            'search' => ['nullable', 'string', 'max:100'],
            'q' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'company_id' => ['nullable', 'integer'],
        ]);
        $term = trim($data['search'] ?? $data['q'] ?? '');
        $perPage = $data['per_page'] ?? 20;

        $page = match ($data['type'] ?? 'individuals') {
            'companies' => $this->companies($term)->paginate($perPage),
            'review' => $this->companies($term)->whereNull('email_verified_at')->paginate($perPage),
            'employees' => $this->employees($term, $data['company_id'] ?? null)->paginate($perPage)
                ->through(function (Employee $e) {
                    // Legacy nests company as {id, name, slug, logo_url} only.
                    $e->company?->makeHidden('logo');

                    return $e;
                }),
            default => $this->individuals($term)->paginate($perPage),
        };

        return response()->json($page->withQueryString());
    }

    /** GET /api/admin/search/counts */
    public function counts(): JsonResponse
    {
        return response()->json([
            'companies' => Company::count(),
            'employees' => Employee::count(),
            'individuals' => User::where('type', User::TYPE_INDIVIDUAL)->count(),
            // Assumption: "review" = companies not yet verified. Confirm against legacy.
            'review' => Company::whereNull('email_verified_at')->count(),
        ]);
    }

    private function individuals(string $term): Builder
    {
        $q = User::query()->where('type', User::TYPE_INDIVIDUAL)->with('metadata')->latest();
        $this->matchUser($q, $term);

        // Legacy individuals rows always carry has_notification (1 = device can receive push),
        // whether or not with_has_notification is sent.
        return $q->select('users.*')->selectRaw('CASE WHEN fcm_token IS NULL THEN 0 ELSE 1 END AS has_notification');
    }

    private function employees(string $term, ?int $companyId): Builder
    {
        return Employee::query()
            ->with(['user.metadata', 'company:id,name,slug,logo'])
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('position', 'like', "%$term%")
                ->orWhereHas('user', fn ($u) => $this->matchUser($u, $term))))
            ->latest();
    }

    private function companies(string $term): Builder
    {
        return Company::query()->withCount(['employees', 'cards'])
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%$term%")->orWhere('email', 'like', "%$term%")->orWhere('slug', 'like', "%$term%")))
            ->latest();
    }

    private function matchUser(Builder $q, string $term): Builder
    {
        return $q->when($term !== '', fn ($q) => $q->where(fn ($w) => $w
            ->where('fName', 'like', "%$term%")->orWhere('lName', 'like', "%$term%")
            ->orWhere('email', 'like', "%$term%")->orWhere('phone_num', 'like', "%$term%")));
    }
}
