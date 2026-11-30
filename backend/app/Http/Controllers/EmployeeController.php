<?php
     
namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Card;
use App\Models\Company;
use App\Models\Employee; 
use App\Models\Department;
use App\Models\LinkType;
use App\Models\NfcInventory;
use App\Models\ProfileLink;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use App\Http\Controllers\Controller;
use App\Traits\ResolvesCompany; 

// Excel Imports/Exports
use App\Imports\EmployeesImport;
use App\Exports\EmployeesExport;
use Maatwebsite\Excel\Facades\Excel;

class EmployeeController extends Controller
{
    use ResolvesCompany;
    /**
     * 1. LIST EMPLOYEES
     * Get all employees for the authenticated company (or Admin's company).
    */
 
    public function index(Request $request): JsonResponse
    {
        // 1. Determine Company Context
        $companyId = $this->getCompanyIdForAction($request->user());

        $perPage = (int) ($request->input('per_page')
            ?? $request->input('perPage')
            ?? $request->input('limit')
            ?? 30);
        $perPage = max(1, min($perPage, 100));

        $fromSearch = $request->input('search');
        $fromQuery = $request->input('q');
        if (is_string($fromSearch) && trim($fromSearch) !== '') {
            $search = trim($fromSearch);
        } elseif (is_string($fromQuery)) {
            $search = trim($fromQuery);
        } else {
            $search = '';
        }
        $searchLike = $search !== '' ? '%' . $search . '%' : null;

        // 2. Fetch Employees with specific Company Card
        $employees = Employee::where('company_id', $companyId)
            ->when($searchLike !== null, function ($query) use ($searchLike, $companyId) {
                $query->where(function ($q) use ($searchLike, $companyId) {
                    $q->where('position', 'like', $searchLike)
                        ->orWhereHas('user', function ($userQuery) use ($searchLike) {
                            $userQuery->where('fName', 'like', $searchLike)
                                ->orWhere('mName', 'like', $searchLike)
                                ->orWhere('lName', 'like', $searchLike)
                                ->orWhere('email', 'like', $searchLike)
                                ->orWhere('phone_num', 'like', $searchLike);
                        })
                        ->orWhereHas('department', function ($deptQuery) use ($searchLike) {
                            $deptQuery->where('name', 'like', $searchLike);
                        })
                        ->orWhereHas('user.cards', function ($cardQuery) use ($searchLike, $companyId) {
                            $cardQuery->where('company_id', $companyId)
                                ->where(function ($cardInner) use ($searchLike) {
                                    $cardInner->where('full_name', 'like', $searchLike)
                                        ->orWhere('position', 'like', $searchLike);
                                });
                        });
                });
            })
            ->with([
                // Filter user cards to fetch ONLY the card belonging to this company
                'user.cards' => function($q) use ($companyId) {
                    $q->where('company_id', $companyId);
                    
                    // Select essential columns and aggregate stats
                    $q->select('id', 'user_id', 'full_name', 'position', 'status'); 
                    $q->withSum('hourlyStats', 'taps');
                    $q->withSum('hourlyStats', 'leads');
                },
                'department', 
                'company'
            ]) 
            ->paginate($perPage);
        
        // 3. Transform Data
        $employees->getCollection()->transform(function ($employee) {

            $companyCard = $employee->user && $employee->user->cards->isNotEmpty() 
                            ? $employee->user->cards->first() 
                            : null;

            $employee->card = $companyCard;

            if ($employee->user && $employee->user->profile_image) {
                $employee->user->profile_image_url = asset('storage/' . $employee->user->profile_image);
            }

            $employee->statistics = [
                'taps'     => $companyCard ? (int) $companyCard->hourly_stats_sum_taps : 0,
                'leads'    => $companyCard ? (int) $companyCard->hourly_stats_sum_leads : 0,
                'contacts' => $companyCard ? (int) $companyCard->hourly_stats_sum_leads : 0,
            ];

            return $employee;
        });
        
        return response()->json([
            'message' => 'Employees retrieved successfully',
            'data'    => $employees
        ]);
    }
    /**
     * 2. ADD NEW EMPLOYEE
     * Handles creating a User or Converting Individual, Linking Employee, and Assigning NFC Card.
     */
    public function store(Request $request): JsonResponse
    {
        // 1. Resolve Company ID
        $companyId = $this->getCompanyIdForAction($request->user());
        
        // 2. Validation
        $request->validate([
            'email'         => 'required|email',
            'fName'         => 'required|string',
            'mName'         => 'nullable|string',
            'lName'         => 'nullable|string',
            'phone_num'     => 'required|string',
            'bio'           => 'nullable|string',
            'age'           => 'nullable|string',
            'sex'           => 'nullable|string',
            'department_id' => [
                'nullable', 
                Rule::exists('departments', 'id')->where('company_id', $companyId)
            ],
            'position'      => 'nullable|string',
            'password'      => 'nullable|min:8',
            'profile_image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif', 'max:4096']
            // 'social_links'   => ['nullable', 'array'],
            // 'social_links.*.link_type_id' => ['required', 'exists:link_types,id'],
            // 'social_links.*.value'       => ['required', 'string'],
        ]);

        try {
            return DB::transaction(function () use ($request, $companyId) {
                
                // A. Check if User Exists
                $user = User::where('email', $request->email)->first();
                
                if ($user) {
                    // --- CASE 1: User Exists ---
                    
                    // 1. Check if already an employee (Globally)
                    if ($user->type === 'employee') {
                        // Check if he is in THIS company specifically to give a clearer message
                        $alreadyInCompany = Employee::where('user_id', $user->id)
                                                    ->where('company_id', $companyId)
                                                    ->exists();
                                                    
                        if ($alreadyInCompany) {
                            throw new \Exception('This user is already added to your company.');
                        } else {
                            // He is an employee in ANOTHER company
                            throw new \Exception('This user is already employed by another company.');
                        }
                    }

                    // 2. Check if Individual (Convert to Employee)
                    if ($user->type === 'individual') {
                        $updateData = ['type' => 'employee'];

                        // Optional: Update profile image if provided during onboarding
                        // (Old image is automatically deleted by the User model trait on update)
                        if ($request->hasFile('profile_image')) {
                            $updateData['profile_image'] = $request->file('profile_image')->store('employees/avatars', 'public');
                        }

                        // We can also update phone or name if you want to force company data
                        // But usually, we just convert the type.
                        $user->update($updateData);
                    } 
                    
                    // Block other types (e.g. if a 'company' email tries to be an employee)
                    if (!in_array($user->type, ['employee', 'individual'])) {
                         throw new \Exception('This account type cannot be added as an employee.');
                    }

                } else {
                    // --- CASE 2: User Does Not Exist (Create New) ---
                    
                    $formattedFName = ucfirst(strtolower(trim($request->fName)));
                    $formattedMName = $request->mName ? ucfirst(strtolower(trim($request->mName))) : null;
                    $formattedLName = ucfirst(strtolower(trim($request->lName)));
                    
                    // Image Upload
                    $imagePath = null;
                    if ($request->hasFile('profile_image')) {
                        $imagePath = $request->file('profile_image')->store('employees/avatars', 'public');
                    }
                    
                    // Slug Logic
                    $cleanPhone = preg_replace('/\D/', '', $request->phone_num);
                    $lastFiveDigits = (strlen($cleanPhone) >= 5) ? substr($cleanPhone, -5) : rand(10000, 99999);
                    $baseSlug = $formattedFName . ($formattedMName ?? '') . $formattedLName . '-' . $lastFiveDigits;
                    $customSlug = $baseSlug;
                    
                    while (User::where('profile_url_slug', $customSlug)->exists()) {
                        $customSlug = $baseSlug . '-' . rand(100, 99999);
                    }
                    
                    $user = User::create([
                        'type'              => 'employee', // Created directly as employee
                        'fName'             => $formattedFName,
                        'lName'             => $formattedLName,
                        'mName'             => $formattedMName,
                        'sex'               => $request->sex,
                        'age'               => $request->age,
                        'bio'               => $request->bio,
                        'email'             => $request->email,
                        // No shared default: without a chosen password the employee sets one via "Forgot password".
                        'password'          => Hash::make($request->password ?: \Illuminate\Support\Str::password(32)),
                        'phone_num'         => $request->phone_num,
                        'profile_url_slug'  => $customSlug,
                        'profile_image'     => $imagePath, 
                        'email_verified_at' => now(), 
                    ]);
                }

                // --- Common Steps (Create Employee Record & NFC) ---

                // Double check duplication in Employee table (Just in case)
                $exists = Employee::where('company_id', $companyId)->where('user_id', $user->id)->exists();
                if ($exists) {
                    throw new \Exception('This user is already an employee in your company.');
                }
                
                // C. Create Employee Record
                $employee = Employee::create([
                    'user_id'       => $user->id,
                    'company_id'    => $companyId,
                    'department_id' => $request->department_id,
                    'position'      => $request->position,
                    'role'          => $request->role ?? 'employee',
                    'status'        => $request->status ?? 'active',
                ]);

                if ($request->department_id) {
                    Department::where('id', $request->department_id)->increment('members');
                }
                
                $employee->load('user', 'department');
                if ($employee->user->profile_image) {
                    $employee->user->profile_image_url = asset('storage/' . $employee->user->profile_image);
                }
                

                
                $companyName = Company::where('id', $companyId)->value('name');
                $fullName = trim(implode(' ', array_filter([
                    $user->fName,
                    $user->mName,
                    $user->lName,
                ])));

                $card = Card::firstOrCreate(
                    [
                        'user_id' => $employee->user_id,
                        'company_id' => $employee->company_id,
                        'type' => 'EMPLOYEE',
                    ],
                    [
                        'company_name' => $companyName,
                        'bio' => $user->bio,
                        'phone_num' => $user->phone_num,
                        'email' => $user->email,
                        'full_name' => $fullName ?: $user->email,
                        'position' => $employee->position ?? 'Employee',
                        'profile_image' => $employee->user->profile_image,
                        'status' => 'ACTIVE',
                        'theme_id' => 'MODERN',
                        'color_scheme' => 'LIGHT',
                        'settings' => ['can_employee_edit' => false],
                        'is_primary' => true,
                    ]
                );

                // // Store social links on the card
                // $socialLinks = $request->input('social_links', []);
                // $maxOrder = ProfileLink::where('card_id', $card->id)->max('order') ?? 0;
                // foreach ($socialLinks as $idx => $item) {
                //     $linkType = LinkType::find($item['link_type_id']);
                //     $finalUrl = $item['value'];
                //     if ($linkType && $linkType->base_url && !str_starts_with($item['value'], 'http')) {
                //         $finalUrl = $linkType->base_url . $item['value'];
                //     }
                //     ProfileLink::create([
                //         'card_id'      => $card->id,
                //         'link_type_id' => $item['link_type_id'],
                //         'url'          => $finalUrl,
                //         'label'        => $linkType->display ?? null,
                //         'order'        => $maxOrder + $idx + 1,
                //         'is_active'    => true,
                //     ]);
                // }

                // $employee->card = $card->load('links.type');
                
                
                return response()->json([
                    'message' => 'Employee added successfully',
                    'data'    => $employee
                ], 201);
            });
            
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Operation failed', 
                'error' => $e->getMessage()
            ], 422);
        }
    }
    
    /**
     * 3. REMOVE EMPLOYEE (permanently deletes the user and all related data)
    */
    public function destroy(Request $request, $id): JsonResponse
    {
        $companyId = $this->getCompanyIdForAction($request->user());

        $employeeRecord = Employee::where('id', $id)
        ->where('company_id', $companyId)
        ->first();

        if (!$employeeRecord) {
            return response()->json(['message' => 'Employee not found'], 404);
        }

        $user = $employeeRecord->user;

        if ($employeeRecord->department_id) {
            Department::where('id', $employeeRecord->department_id)->decrement('members');
        }

        // Delete the user (User::boot deleting event handles:
        //   - Nullifying NfcInventory records
        //   - Force-deleting cards with image cleanup
        // Cascade DB constraints handle:
        //   - Employee record (user_id cascade)
        //   - Visits, orders, OTP codes, social accounts, metadata,
        //     statistics, subscriptions, locations, etc.)
        if (!$user) {
            $employeeRecord->delete();

            return response()->json(['message' => 'Employee permanently deleted']);
        }

        // An account with cards outside this company (e.g. the personal card every self-registered
        // customer has) belongs to that person: only unlink it. Deleting it would let a company wipe
        // any customer's account after adding them by email.
        $hasOwnCards = \App\Models\Card::withTrashed()->where('user_id', $user->id)
            ->where(fn ($q) => $q->whereNull('company_id')->orWhere('company_id', '!=', $companyId))
            ->exists();

        if ($hasOwnCards) {
            DB::transaction(function () use ($user, $employeeRecord, $companyId) {
                \App\Models\Card::where('user_id', $user->id)->where('company_id', $companyId)->get()->each->forceDelete();
                \App\Models\NfcInventory::where('user_id', $user->id)->where('company_id', $companyId)
                    ->update(['user_id' => null, 'status' => 'IN_STOCK']);
                $employeeRecord->delete();
                if ($user->type === 'employee') {
                    $user->update(['type' => 'individual']);
                }
            });

            return response()->json(['message' => 'Employee removed from the company. Their personal account was kept.']);
        }

        // Company-created account (only this company's cards): delete it as before.
        $user->tokens()->delete();
        $user->delete();

        return response()->json(['message' => 'Employee permanently deleted']);
    }
    
    /**
     * 4. UPDATE MEDIA
     */
    public function updateMedia(Request $request, $id): JsonResponse
    {
        $companyId = $this->getCompanyIdForAction($request->user());

        $employeeRecord = Employee::where('id', $id)
                                  ->where('company_id', $companyId)
                                  ->firstOrFail();
                                  
        $targetUser = $employeeRecord->user; 

        $request->validate([
            'profile_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:4096',
            'profile_video' => 'nullable|mimetypes:video/avi,video/mpeg,video/mp4|max:20480',
        ]);

        // Old files are automatically deleted by the User model trait on update
        $data = [];
        $disk = Storage::disk('public');

        if ($request->hasFile('profile_image')) {
            if (!$disk->exists('avatars')) $disk->makeDirectory('avatars');
            $data['profile_image'] = $request->file('profile_image')->store('avatars', 'public');
        }

        if ($request->hasFile('profile_video')) {
            if (!$disk->exists('profile_videos')) $disk->makeDirectory('profile_videos');
            $data['profile_video'] = $request->file('profile_video')->store('profile_videos', 'public');
        }

        if (!empty($data)) {
            $targetUser->update($data);
        }

        return response()->json([
            'message' => 'Media updated successfully',
            'data' => [
                'user_id' => $targetUser->id,
                'profile_image_url' => $targetUser->profile_image ? asset('storage/' . $targetUser->profile_image) : null,
            ]
        ]);
    }

    /**
     * 5. UPDATE STATUS/ROLE
     */
    public function updateStatus(Request $request, $id): JsonResponse
    {
        $companyId = $this->getCompanyIdForAction($request->user());
        $employee = Employee::where('id', $id)->where('company_id', $companyId)->firstOrFail();

        $data = $request->validate([
            'status' => 'nullable|in:active,pending,inactive',
            'role' => 'nullable|in:admin,employee,manager,subscriber',
            'roles' => 'nullable|in:admin,employee,manager,subscriber', // old name, still accepted
        ]);

        $changes = array_filter([
            'status' => $data['status'] ?? null,
            'role' => $data['role'] ?? $data['roles'] ?? null,
        ]);
        if ($changes) {
            $employee->forceFill($changes)->save();
        }

        return response()->json(['message' => 'Status updated', 'data' => $employee]);
    }

    /**
     * 6. CHECK SLUG AVAILABILITY
     */
    public function checkSlugAvailability(Request $request): JsonResponse
    {
        $companyId = $this->getCompanyIdForAction($request->user());

        $validated = $request->validate([
            'slug' => ['required', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'employee_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('employees', 'id')->where('company_id', $companyId),
            ],
        ]);

        $excludeUserId = null;
        if (!empty($validated['employee_id'])) {
            $excludeUserId = Employee::where('id', $validated['employee_id'])
                ->where('company_id', $companyId)
                ->value('user_id');
        }

        $normalized = $this->normalizeProfileSlug($validated['slug']);

        return response()->json([
            'slug'      => $normalized ?? Str::slug($validated['slug']),
            'available' => $normalized !== null && $this->isProfileSlugAvailable($validated['slug'], $excludeUserId),
        ]);
    }

    /**
     * 7. UPDATE INFO
     */
    public function updateInfo(Request $request, $id): JsonResponse
    {
        $companyId = $this->getCompanyIdForAction($request->user());

        $employee = Employee::where('id', $id)
            ->where('company_id', $companyId)
            ->with('user')
            ->firstOrFail();

        if ($request->isMethod('get')) {
            return response()->json([
                'message' => 'Employee info retrieved successfully',
                'data'    => $this->enrichEmployeeInfoPayload($employee, $companyId),
            ]);
        }

        $request->validate([
            'fName'            => ['sometimes', 'nullable', 'string', 'max:255'],
            'mName'            => ['sometimes', 'nullable', 'string', 'max:255'],
            'lName'            => ['sometimes', 'nullable', 'string', 'max:255'],
            // Email may be sent back unchanged by the edit form, but not changed by the company.
            'email'            => ['sometimes', 'nullable', 'email', function ($attribute, $value, $fail) use ($employee) {
                if ($value !== null && strcasecmp($value, (string) $employee->user->email) !== 0) {
                    $fail('Employees change their own email address from their account.');
                }
            }],
            'phone_num'        => ['sometimes', 'nullable', 'string', 'max:20'],
            // Companies can't set an employee's password or change their email: employees may be
            // existing customer accounts, so that would hand the company their login.
            'password'         => ['prohibited'],
            'profile_image'    => ['sometimes', 'nullable', 'image', 'mimes:jpeg,png,jpg,gif', 'max:4096'],
            'position'         => ['sometimes', 'nullable', 'string', 'max:255'],
            'role'             => ['sometimes', 'nullable', 'string', 'max:50'],
            'department_id'    => [
                'sometimes', 'nullable', 'integer',
                Rule::exists('departments', 'id')->where('company_id', $companyId),
            ],
            'sex'              => ['sometimes', 'nullable', 'string'],
            'age'              => ['sometimes', 'nullable', 'string'],
            'bio'              => ['sometimes', 'nullable', 'string'],
            'profile_language' => ['sometimes', 'nullable', 'string'],
            'status'           => ['sometimes', 'nullable', 'string'],
            'slug'             => [
                'sometimes',
                'nullable',
                'string',
                'max:255',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
            ],
        ]);

        return DB::transaction(function () use ($request, $employee, $companyId) {

            // A. Update User Data
            $userDataToUpdate = $request->only([
                'email', 'sex', 'age', 'bio', 'profile_language'
            ]);

            // 1. Handle Password
            if ($request->filled('password')) {
                $userDataToUpdate['password'] = Hash::make($request->password);
            }

            // 2. Handle Profile Image (old image is automatically deleted by the User model trait on update)
            if ($request->hasFile('profile_image')) {
                $userDataToUpdate['profile_image'] = $request->file('profile_image')->store('employees/avatars', 'public');
            }

            // 3. Name Formatting (slug changes only when slug is sent explicitly)
            if ($request->hasAny(['fName', 'mName', 'lName', 'phone_num'])) {
                $rawFName = $request->filled('fName') ? $request->fName : $employee->user->fName;
                $rawMName = $request->has('mName') ? $request->mName : $employee->user->mName;
                $rawLName = $request->filled('lName') ? $request->lName : $employee->user->lName;
                $rawPhone = $request->filled('phone_num') ? $request->phone_num : $employee->user->phone_num;

                $formattedFName = ucfirst(strtolower(trim($rawFName)));
                $formattedMName = $rawMName ? ucfirst(strtolower(trim($rawMName))) : null;
                $formattedLName = ucfirst(strtolower(trim($rawLName)));

                if ($request->filled('fName')) {
                    $userDataToUpdate['fName'] = $formattedFName;
                }
                if ($request->has('mName')) {
                    $userDataToUpdate['mName'] = $formattedMName;
                }
                if ($request->filled('lName')) {
                    $userDataToUpdate['lName'] = $formattedLName;
                }
                if ($request->filled('phone_num')) {
                    $userDataToUpdate['phone_num'] = $rawPhone;
                }
            }

            // 4. Explicit slug update
            if ($request->filled('slug')) {
                $normalized = $this->normalizeProfileSlug($request->slug);
                if ($normalized === null) {
                    throw ValidationException::withMessages([
                        'slug' => ['The slug is invalid.'],
                    ]);
                }
                if (!$this->isProfileSlugAvailable($request->slug, $employee->user_id)) {
                    throw ValidationException::withMessages([
                        'slug' => ['This profile URL is already taken.'],
                    ]);
                }
                $userDataToUpdate['profile_url_slug'] = $normalized;
            }

            // Perform User Update
            if (!empty($userDataToUpdate)) {
                $employee->user->update($userDataToUpdate);
            }

            // B. Update Employee Data
            $employeeDataToUpdate = $request->only(['position', 'status', 'department_id']);
            if ($request->has('role')) {
                $employeeDataToUpdate['role'] = $request->role;
            }

            if (!empty($employeeDataToUpdate)) {
                $employee->update($employeeDataToUpdate);
            }

            // Refresh models for Card sync
            $employee->refresh();
            $user = $employee->user->fresh();

            // C. SYNC WITH CARDS
            $fullName = $user->fName . ($user->mName ? ' ' . $user->mName : '') . ' ' . $user->lName;

            Card::where('user_id', $user->id)
                ->where('company_id', $companyId)
                ->update([
                    'full_name'     => $fullName,
                    'phone_num'     => $user->phone_num,
                    'email'         => $user->email,
                    'bio'           => $user->bio,
                    'position'      => $employee->position,
                    'profile_image' => $user->profile_image,
                ]);

            return response()->json([
                'message' => 'Employee info and cards updated successfully',
                'data'    => $this->enrichEmployeeInfoPayload($employee, $companyId),
            ]);
        });
    }


    /**
     * 7. IMPORT
     */
    public function import(Request $request): JsonResponse
    {
        $request->validate(['file' => ['required', 'mimes:xlsx,xls,csv', 'max:2048']]);
        $companyId = $this->getCompanyIdForAction($request->user());
        
        try {
            Excel::import(new EmployeesImport($companyId), $request->file('file'));
            return response()->json(['message' => 'Employees imported successfully']);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * 8. EXPORT
     */
    public function export(Request $request)
    {
        $companyId = $this->getCompanyIdForAction($request->user());
        $format = strtolower($request->input('format', 'xlsx'));
        $fileName = ($format === 'csv') ? 'employees.csv' : 'employees.xlsx';
        $writerType = ($format === 'csv') ? \Maatwebsite\Excel\Excel::CSV : \Maatwebsite\Excel\Excel::XLSX;
        
        return Excel::download(new EmployeesExport($companyId), $fileName, $writerType);
    }

    /**
     * 9. UPDATE DEPARTMENT
     */
    public function updateDepartment(Request $request, $id): JsonResponse
    {
        $companyId = $this->getCompanyIdForAction($request->user());
        
        $employee = Employee::where('id', $id)
                            ->where('company_id', $companyId)
                            ->firstOrFail();

        $request->validate([
            'department_id' => [
                'required', 
                'integer',
                Rule::exists('departments', 'id')->where('company_id', $companyId),
            ],
        ]);

        $employee->update(['department_id' => $request->department_id]);

        return response()->json([
            'message' => 'Employee moved to new department successfully',
            'data' => $employee->load('department')
        ]);
    }
    /**
     * 10. UPDATE Subscription
     */
    public function updateSubscription(Request $request, $id): JsonResponse
    {
        $companyId = $this->getCompanyIdForAction($request->user());
        $employeeRecord = Employee::where('user_id', $id)
                                  ->where('company_id', $companyId)
                                  ->firstOrFail();
        
        $data = $request->validate([
            'subscription_plan_name' => 'nullable|string',
            'subscription_end_date'  => 'nullable|date',
        ]);

        $employeeRecord->user->update($data);
        $updatedData = $employeeRecord->user;

        return response()->json([
            'message' => 'Subscription updated successfully', 
            'data'    => $updatedData
        ]);
    }

    /**
     * 11. Get Employees By Department
     */

    public function getByDepartment(Request $request, $departmentId)
    {
        $user = $request->user();

        // 1. Find Department
        $department = Department::find($departmentId);

        if (!$department) {
            return response()->json(['message' => 'Department not found'], 404);
        }

        // 2. Authorization Check
        $canAccess = false;

        // Case A: Authenticated as Company
        if ($user instanceof Company) {
            if ($user->id == $department->company_id) {
                $canAccess = true;
            }
        }
        // Case B: Authenticated as User (Employee)
        elseif ($user instanceof User) {
            $currentEmployee = Employee::where('user_id', $user->id)->first();

            if ($currentEmployee) {
                // Allow if: Employee is in this specific department
                if ($currentEmployee->department_id == $departmentId) {
                    $canAccess = true;
                }
                // Allow if: Employee is Admin/Manager of the same company (View All Access)
                elseif ($currentEmployee->company_id == $department->company_id && in_array($currentEmployee->role, ['admin', 'manager'])) {
                    $canAccess = true;
                }
            }
        }

        if (!$canAccess) {
            return response()->json(['message' => 'Access Denied: You are not a member of this department.'], 403);
        }

        // 3. Fetch Employees
        $employees = Employee::where('department_id', $departmentId)
            ->where('company_id', $department->company_id)
            ->with(['user' => function($q) {
                $q->select('id', 'fName', 'lName', 'email', 'phone_num', 'profile_image', 'profile_url_slug');
            }])
            ->latest()
            ->paginate(100);

        // 4. Format Data
        $formattedEmployees = $employees->getCollection()->map(function ($emp) {
            if (!$emp->user) return null;
            
            return [
                'employee_id' => $emp->id,
                'user_id'     => $emp->user->id,
                'name'        => trim($emp->user->fName . ' ' . $emp->user->lName),
                'slug'        => $emp->user->profile_url_slug ,
                'email'       => $emp->user->email,
                'phone'       => $emp->user->phone_num,
                'position'    => $emp->position,
                'role'        => $emp->role,
                'status'      => $emp->status,
                'image'       => $emp->user->profile_image 
                ? asset('storage/' . $emp->user->profile_image) 
                : null,
                'joined_at'   => $emp->created_at->format('Y-m-d'),
            ];
        })->filter()->values();

        return response()->json([
            'department_info' => [
                'id'          => $department->id,
                'name'        => $department->name,
                'description' => $department->description
            ],
            'employees' => $employees->setCollection($formattedEmployees)
        ]);
    }

    private function normalizeProfileSlug(string $slug): ?string
    {
        $normalized = Str::slug($slug);

        return $normalized !== '' ? $normalized : null;
    }

    private function isProfileSlugAvailable(string $slug, ?int $excludeUserId = null): bool
    {
        $normalized = $this->normalizeProfileSlug($slug);
        if ($normalized === null) {
            return false;
        }

        $userTaken = User::where('profile_url_slug', $normalized)
            ->when($excludeUserId !== null, fn ($query) => $query->where('id', '!=', $excludeUserId))
            ->exists();

        if ($userTaken) {
            return false;
        }

        return !Company::where('slug', $normalized)->exists();
    }

    private function enrichEmployeeInfoPayload(Employee $employee, int $companyId): Employee
    {
        $employee->load(['user', 'department']);

        $primaryCard = Card::where('user_id', $employee->user_id)
            ->where('company_id', $companyId)
            ->where('is_primary', true)
            ->first();

        if ($primaryCard) {
            $employee->card_id = $primaryCard->id;
        }

        if ($employee->user?->profile_image) {
            $employee->user->profile_image_url = asset('storage/' . $employee->user->profile_image);
        }

        $employee->slug = $employee->user?->profile_url_slug;

        return $employee;
    }
}