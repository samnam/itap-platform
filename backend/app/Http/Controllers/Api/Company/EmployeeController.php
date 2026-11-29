<?php

namespace App\Http\Controllers\Api\Company;

use App\Models\Card;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class EmployeeController extends CompanyController
{
    private const SLUG = ['regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', 'max:80'];

    private const AGES = ['16-25', '26-36', '37-45', '+45'];

    /** GET /api/company/employees?search=&department_id=&status=&page=&per_page= -> {success, data: paginator} */
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'search' => ['nullable', 'string', 'max:100'], 'q' => ['nullable', 'string', 'max:100'],
            'department_id' => ['nullable', 'integer'], 'status' => ['nullable', 'in:active,pending,inactive'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:200'],
        ]);
        $term = trim($data['search'] ?? $data['q'] ?? '');

        $page = $this->company($request)->employees()
            ->with(['user', 'department:id,name'])
            ->when($data['department_id'] ?? null, fn ($q, $d) => $q->where('department_id', $d))
            ->when($data['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w->where('position', 'like', "%$term%")
                ->orWhereHas('user', fn ($u) => $u->where('fName', 'like', "%$term%")->orWhere('lName', 'like', "%$term%")->orWhere('email', 'like', "%$term%"))))
            ->latest()->paginate($data['per_page'] ?? 20)->withQueryString()
            ->through(fn (Employee $e) => $this->present($e));

        return response()->json(['success' => true, 'data' => $page]);
    }

    /** GET /api/company/employees/department?department_id= (list for pickers; unassigned when omitted) */
    public function byDepartment(Request $request): JsonResponse
    {
        $deptId = $request->integer('department_id') ?: null;
        $list = $this->company($request)->employees()->with('user')
            ->where('department_id', $deptId)->get()->map(fn ($e) => $this->present($e));

        return response()->json(['success' => true, 'data' => $list]);
    }

    /** POST /api/company/employees (multipart). Creates login, employee row and primary card. */
    public function store(Request $request): JsonResponse
    {
        $company = $this->company($request);
        $data = $request->validate($this->rules($company));

        $employee = DB::transaction(function () use ($request, $company, $data) {
            $user = User::create([
                'type' => User::TYPE_EMPLOYEE,
                'account_type' => User::TYPE_EMPLOYEE,
                'fName' => $data['fName'], 'lName' => $data['lName'] ?? null,
                'email' => $data['email'], 'phone_num' => $data['phone_num'] ?? null,
                'sex' => $data['sex'] ?? null, 'age' => $data['age'] ?? null,
                'password' => $data['password'] ?? Str::password(16),
                'profile_url_slug' => $this->uniqueUserSlug($data['slug'] ?? Str::slug($data['fName'].' '.($data['lName'] ?? ''))),
                'profile_image' => $this->storeImage($request, $company),
                'email_verified_at' => now(),
            ]);
            $employee = $company->employees()->create($this->employeeFields($data) + ['user_id' => $user->id]);
            Card::create(['user_id' => $user->id, 'company_id' => $company->id, 'is_primary' => true, 'slug' => $employee->slug ?? $user->profile_url_slug]);

            return $employee;
        });

        return response()->json(['success' => true, 'message' => 'Employee created', 'data' => $this->present($employee->load('user', 'department:id,name'))], 201);
    }

    /** GET /api/company/employees/{id}/info */
    public function show(Request $request, int $id): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $this->present($this->find($request, $id))]);
    }

    /** PUT (or POST with _method=PUT) /api/company/employees/{id}/info */
    public function update(Request $request, int $id): JsonResponse
    {
        $company = $this->company($request);
        $employee = $this->find($request, $id);
        $data = $request->validate($this->rules($company, $employee));

        DB::transaction(function () use ($request, $company, $employee, $data) {
            $userFields = collect($data)->only(['fName', 'lName', 'email', 'phone_num', 'sex', 'age'])->filter(fn ($v, $k) => $request->has($k))->all();
            if (! empty($data['password'])) {
                $userFields['password'] = $data['password'];
            }
            if ($path = $this->storeImage($request, $company)) {
                $this->deleteLocal($employee->user->profile_image);
                $userFields['profile_image'] = $path;
            }
            $employee->user->update($userFields);
            $employee->update(collect($this->employeeFields($data))->filter(fn ($v, $k) => $request->has($k) || ($k === 'status' && $request->has('employee_status')) || ($k === 'role' && $request->has('roles')))->all());
        });

        return response()->json(['success' => true, 'message' => 'Employee updated', 'data' => $this->present($employee->fresh(['user', 'department:id,name']))]);
    }

    /** DELETE /api/company/employees/{id}: removes the employee and their login. Owners can't be removed here. */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $employee = $this->find($request, $id);
        if ($employee->user_id === $request->user()->id) {
            return response()->json(['message' => 'You cannot remove yourself.'], 422);
        }
        DB::transaction(function () use ($employee) {
            $employee->user->nfcTags()->update(['user_id' => null, 'status' => 'IN_STOCK']);
            $employee->user->delete();
        });

        return response()->json(['success' => true, 'message' => 'Employee deleted']);
    }

    /** GET /api/company/employees/slug/check?slug=&employee_id= -> {available, slug} */
    public function checkSlug(Request $request): JsonResponse
    {
        $request->validate(['slug' => ['required', 'string', ...self::SLUG], 'employee_id' => ['nullable', 'integer']]);
        $slug = $request->string('slug')->toString();
        $ignore = $request->integer('employee_id') ?: null;

        return response()->json(['available' => $this->slugAvailable($slug, $ignore), 'slug' => $slug]);
    }

    private function rules(Company $company, ?Employee $employee = null): array
    {
        $req = $employee ? 'sometimes' : 'required';

        return [
            'fName' => [$req, 'string', 'max:100'],
            'lName' => ['nullable', 'string', 'max:100'],
            'email' => [$req, 'email', 'max:255', Rule::unique('users', 'email')->ignore($employee?->user_id)],
            'phone_num' => ['nullable', 'string', 'max:32'],
            'position' => ['nullable', 'string', 'max:255'],
            'organization' => ['nullable', 'string', 'max:255'],
            'department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')->where('company_id', $company->id)],
            'role' => ['nullable', 'in:admin,employee,manager,subscriber'],
            'roles' => ['nullable', 'in:admin,employee,manager,subscriber'],
            'status' => ['nullable', 'in:active,pending,inactive'],
            'employee_status' => ['nullable', 'in:active,pending,inactive'],
            'profile_short_description' => ['nullable', 'string', 'max:1000'],
            'sex' => ['nullable', 'in:Male,Female,male,female'],
            'age' => ['nullable', Rule::in(self::AGES)],
            'password' => ['nullable', 'string', 'min:8', 'max:100'],
            'slug' => ['nullable', 'string', ...self::SLUG, function ($attr, $value, $fail) use ($employee) {
                if ($value && ! $this->slugAvailable($value, $employee?->id)) {
                    $fail('This profile URL is already taken.');
                }
            }],
            'profile_image' => ['nullable', 'image', 'max:800'], // legacy client limit: 800 KB
            'image' => ['nullable', 'image', 'max:800'],
            'file' => ['nullable', 'image', 'max:800'],
            'photo' => ['nullable', 'image', 'max:800'],
        ];
    }

    /** Legacy clients send blank strings for empty multipart fields; treat them as "not set". */
    private function employeeFields(array $d): array
    {
        $blank = fn ($v) => $v === '' ? null : $v;

        return array_filter([
            'department_id' => $blank($d['department_id'] ?? null),
            'position' => $blank($d['position'] ?? null),
            'organization' => $blank($d['organization'] ?? null),
            'profile_short_description' => $blank($d['profile_short_description'] ?? null),
            'role' => $blank($d['role'] ?? $d['roles'] ?? null) ?? 'employee',
            'status' => $blank($d['status'] ?? $d['employee_status'] ?? null) ?? 'active',
            'slug' => $blank($d['slug'] ?? null),
        ], fn ($v, $k) => $v !== null || in_array($k, ['department_id'], true), ARRAY_FILTER_USE_BOTH);
    }

    private function present(Employee $e): array
    {
        $user = $e->user;

        return $e->toArray() + [
            'fName' => $user?->fName, 'lName' => $user?->lName, 'email' => $user?->email, 'phone_num' => $user?->phone_num,
            'profile_image' => $user?->profile_image, 'card_id' => $user?->cards()->where('is_primary', true)->value('id'),
        ];
    }

    private function find(Request $request, int $id): Employee
    {
        return $this->company($request)->employees()->with(['user', 'department:id,name'])->findOrFail($id);
    }

    private function slugAvailable(string $slug, ?int $ignoreEmployeeId): bool
    {
        $ignoreUserId = $ignoreEmployeeId ? Employee::whereKey($ignoreEmployeeId)->value('user_id') : null;

        return ! Employee::where('slug', $slug)->when($ignoreEmployeeId, fn ($q) => $q->whereKeyNot($ignoreEmployeeId))->exists()
            && ! User::where('profile_url_slug', $slug)->when($ignoreUserId, fn ($q) => $q->whereKeyNot($ignoreUserId))->exists()
            && ! Company::where('slug', $slug)->exists();
    }

    private function uniqueUserSlug(string $base): string
    {
        $base = Str::slug($base) ?: 'user';
        $slug = $base;
        while (User::where('profile_url_slug', $slug)->exists() || Company::where('slug', $slug)->exists()) {
            $slug = $base.'-'.Str::lower(Str::random(4));
        }

        return $slug;
    }

    private function storeImage(Request $request, Company $company): ?string
    {
        foreach (['profile_image', 'image', 'file', 'photo'] as $key) {
            if ($request->hasFile($key)) {
                return $request->file($key)->store('employees/avatars', 'public');
            }
        }

        return null;
    }

    private function deleteLocal(?string $path): void
    {
        if ($path && ! preg_match('#^https?://#', $path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
