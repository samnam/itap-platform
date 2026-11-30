<?php

namespace App\Http\Controllers;

use App\Models\Card;
use App\Models\Company;
use App\Models\Department;
use App\Models\Employee;
use App\Models\LinkType;
use App\Models\ProfileLink;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

class SuperAdminEmployeeController extends Controller
{
    /**
     * Bulk-create employees for a company. Send multipart/form-data:
     * - company_id (required)
     * - employees: JSON array of objects with email, name, phone_num, optional age, sex, position, password, links
     * - links: map of link_types.id => URL string, e.g. {"1":"https://facebook.com/x"}, or list of {link_type_id, url|value}
     * - profile_images: optional array of image files in the same order as employees (profile_images[0], profile_images[1], …)
     */
    public function bulkStore(Request $request): JsonResponse
    {
        $employeesPayload = $request->input('employees');
        if (is_string($employeesPayload)) {
            $decoded = json_decode($employeesPayload, true);
            $employeesPayload = is_array($decoded) ? $decoded : null;
        }

        $validator = Validator::make(
            [
                'company_id' => $request->input('company_id'),
                'employees' => $employeesPayload,
            ],
            [
                'company_id' => ['required', 'integer', Rule::exists('companies', 'id')],
                'employees' => ['required', 'array', 'min:1', 'max:100'],
                'employees.*.email' => ['required', 'email', 'distinct'],
                'employees.*.name' => ['required', 'string', 'max:255'],
                'employees.*.phone_num' => ['required', 'string', 'max:255'],
                'employees.*.age' => ['nullable', 'string', 'max:50'],
                'employees.*.sex' => ['nullable', 'string', 'max:50'],
                'employees.*.position' => ['nullable', 'string', 'max:255'],
                'employees.*.department' => ['nullable', 'string', 'max:255'],
                'employees.*.password' => ['nullable', 'string', 'min:8'],
                'employees.*.links' => ['nullable', 'array'],
            ]
        );

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        /** @var array<int, array<string, mixed>> $employeesPayload */
        $company = Company::findOrFail((int) $request->input('company_id'));

        $profileImages = $request->file('profile_images');
        if ($profileImages instanceof UploadedFile) {
            $profileImages = [$profileImages];
        }
        /** @var list<UploadedFile>|array<int, UploadedFile> $profileImages */
        $profileImages = is_array($profileImages) ? $profileImages : [];

        // Pre-validate all profile images before any DB work
        foreach ($employeesPayload as $index => $row) {
            $imageFile = $profileImages[$index] ?? null;

            if ($imageFile instanceof UploadedFile) {
                $imgValidator = Validator::make(
                    ['profile_image' => $imageFile],
                    ['profile_image' => ['required', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:4096']]
                );
                if ($imgValidator->fails()) {
                    return response()->json([
                        'message' => 'Validation failed',
                        'errors' => [
                            "profile_images[{$index}]" => $imgValidator->errors()->first('profile_image'),
                        ],
                    ], 422);
                }
            }
        }

        // All-or-nothing: collect every failure inside one transaction, then roll back if any exist
        $failures = [];

        try {
            DB::transaction(function () use ($employeesPayload, $company, $profileImages, &$failures): void {
                foreach ($employeesPayload as $index => $row) {
                    $imageFile = $profileImages[$index] ?? null;

                    try {
                        $this->createSingleEmployeeFromBulkRow($company, $row, $imageFile);
                    } catch (Throwable $e) {
                        $failures[] = [
                            'index' => $index,
                            'email' => $row['email'] ?? null,
                            'reason' => $e->getMessage(),
                        ];
                    }
                }

                // If anything failed, roll back the whole transaction
                if ($failures !== []) {
                    throw new \RuntimeException('__BULK_ROLLBACK__');
                }
            });
        } catch (Throwable $e) {
            if ($e->getMessage() !== '__BULK_ROLLBACK__') {
                // Unexpected error — re-throw (Laravel will handle it)
                throw $e;
            }
        }

        // If we have failures the transaction was rolled back — nothing was created
        if ($failures !== []) {
            // Group by reason: "Reason text: email1, email2."
            $grouped = [];
            foreach ($failures as $f) {
                $reason = $f['reason'];
                $grouped[$reason][] = $f['email'] ?? ('row ' . $f['index']);
            }

            $parts = [];
            foreach ($grouped as $reason => $emails) {
                $parts[] = $reason . ': ' . implode(', ', $emails);
            }

            $detailMessage = implode('. ', $parts);

            return response()->json([
                'message' => "{$detailMessage}. No employees were created.",
                'errors' => $failures,
            ], 422);
        }

        $okCount = count($employeesPayload);

        return response()->json([
            'message' => "All {$okCount} employees created successfully.",
            'created_count' => $okCount,
        ], 201);
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function createSingleEmployeeFromBulkRow(Company $company, array $row, ?UploadedFile $imageFile): array
    {
        $email = strtolower(trim((string) $row['email']));
        [$fName, $lName] = $this->splitEmployeeName((string) $row['name']);

        $user = User::where('email', $email)->first();

        if ($user) {
            throw new \RuntimeException('This user is already employed by another company.');
        } else {
            $imagePath = null;
            if ($imageFile instanceof UploadedFile) {
                $imagePath = $imageFile->store('employees/avatars', 'public');
            }

            $slug = $this->generateUniqueEmployeeSlug($fName, $lName);

            $user = User::create([
                'type' => 'employee',
                'fName' => $fName,
                'mName' => null,
                'lName' => $lName !== '' ? $lName : null,
                'email' => $email,
                'password' => Hash::make(isset($row['password']) && $row['password'] !== ''
                    ? (string) $row['password']
                    : \Illuminate\Support\Str::password(32)), // no shared default; employee resets it
                'phone_num' => $row['phone_num'],
                'age' => array_key_exists('age', $row) ? $row['age'] : null,
                'sex' => array_key_exists('sex', $row) ? $row['sex'] : null,
                'profile_url_slug' => $slug,
                'profile_image' => $imagePath,
                'email_verified_at' => now(),
            ]);
        }

        $existsEmployee = Employee::where('company_id', $company->id)->where('user_id', $user->id)->exists();
        if ($existsEmployee) {
            throw new \RuntimeException('This user is already an employee in this company.');
        }

        $department = $this->resolveOrCreateDepartment($company, (string) ($row['department'] ?? ''));

        $employee = Employee::create([
            'user_id' => $user->id,
            'company_id' => $company->id,
            'department_id' => $department?->id,
            'position' => $row['position'] ?? null,
            'role' => 'Employee',
            'status' => 'active',
        ]);

        if ($department) {
            $department->increment('members');
        }

        $fullName = trim(implode(' ', array_filter([
            $user->fName,
            $user->mName,
            $user->lName,
        ]))) ?: $user->email;

        $card = Card::firstOrCreate(
            [
                'user_id' => $employee->user_id,
                'company_id' => $employee->company_id,
                'type' => 'employee',
            ],
            [
                'company_name' => $company->name,
                'bio' => $user->bio,
                'phone_num' => $user->phone_num,
                'email' => $user->email,
                'full_name' => $fullName ?: $user->email,
                'position' => $employee->position ?? 'Employee',
                'profile_image' => $user->profile_image,
                'status' => 'ACTIVE',
                'theme_id' => 'MODERN',
                'color_scheme' => 'LIGHT',
                'settings' => ['can_employee_edit' => false],
                'is_primary' => true,
            ]
        );

        $linksStored = $this->storeProfileLinksForCard($card->id, $row['links'] ?? []);

        return [
            'email' => $email,
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'card_id' => $card->id,
            'links_stored' => $linksStored,
        ];
    }

    /**
     * @param  array<mixed>|mixed  $links
     */
    private function storeProfileLinksForCard(string $cardId, mixed $links): int
    {
        if ($links === null || !is_array($links) || $links === []) {
            return 0;
        }

        $pairs = [];

        if ($this->isSequentialArray($links)) {
            foreach ($links as $item) {
                if (!is_array($item)) {
                    continue;
                }

                $tid = $item['link_type_id'] ?? $item['linkTypeId'] ?? null;
                $url = $item['url'] ?? $item['value'] ?? null;
                if ($tid === null || $url === null || trim((string) $url) === '') {
                    continue;
                }

                $pairs[(string) $tid] = trim((string) $url);
            }
        } else {
            foreach ($links as $linkTypeKey => $url) {
                if ($url === null || (!is_string($url) && !is_numeric($url))) {
                    continue;
                }

                $trimmed = trim((string) $url);
                if ($trimmed === '') {
                    continue;
                }

                $pairs[(string) $linkTypeKey] = $trimmed;
            }
        }

        if ($pairs === []) {
            return 0;
        }

        $maxOrder = ProfileLink::where('card_id', $cardId)->max('order') ?? 0;
        $order = (int) $maxOrder;
        $count = 0;

        foreach ($pairs as $linkTypeIdStr => $value) {
            if (!ctype_digit((string) $linkTypeIdStr)) {
                throw new \InvalidArgumentException("Invalid link_type id: {$linkTypeIdStr}");
            }

            $linkType = LinkType::find((int) $linkTypeIdStr);
            if (!$linkType) {
                throw new \InvalidArgumentException("Link type id {$linkTypeIdStr} does not exist.");
            }

            $finalUrl = $this->finalizeProfileLinkUrl($linkType, $value);

            ProfileLink::create([
                'card_id' => $cardId,
                'link_type_id' => $linkType->id,
                'url' => $finalUrl,
                'label' => $linkType->display,
                'order' => ++$order,
                'is_active' => true,
            ]);

            $count++;
        }

        return $count;
    }

    private function finalizeProfileLinkUrl(LinkType $linkType, string $value): string
    {
        $value = trim($value);
        if ($linkType->base_url && !str_starts_with($value, 'http://') && !str_starts_with($value, 'https://')) {
            return $linkType->base_url . ltrim($value, '/');
        }

        return $value;
    }

    /**
     * @param  array<mixed>  $arr
     */
    private function isSequentialArray(array $arr): bool
    {
        if ($arr === []) {
            return true;
        }

        return array_keys($arr) === range(0, count($arr) - 1);
    }

    private function splitEmployeeName(string $fullName): array
    {
        $parts = preg_split('/\s+/', trim($fullName), 2);
        $fName = ucfirst(strtolower($parts[0] ?? '')) ?: 'Employee';
        $lName = isset($parts[1]) ? ucwords(strtolower($parts[1])) : '';

        return [$fName, $lName];
    }

    private function generateUniqueEmployeeSlug(string $fName, string $lName): string
    {
        $base = Str::slug(strtolower(trim($fName . ' ' . $lName))) ?: 'employee';

        do {
            $slug = $base . '-' . rand(1000, 9999);
        } while (User::where('profile_url_slug', $slug)->exists());

        return $slug;
    }

    private function resolveOrCreateDepartment(Company $company, string $name): ?Department
    {
        if ($name === '') {
            return null;
        }

        $department = Department::where('company_id', $company->id)
            ->whereRaw('LOWER(name) = ?', [strtolower($name)])
            ->first();

        if ($department) {
            return $department;
        }

        return Department::create([
            'company_id'  => $company->id,
            'name'        => $name,
            'description' => null,
            'members'     => 0,
            'status'      => 'active',
        ]);
    }
}
