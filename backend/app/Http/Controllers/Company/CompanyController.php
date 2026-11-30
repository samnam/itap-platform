<?php

namespace App\Http\Controllers\Company;

use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\Employee;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;


class CompanyController extends Controller
{
    public function uploadLogo(Request $request): JsonResponse
    {
        $request->validate([
            'logo' => ['required', 'image', 'mimes:jpeg,png,jpg,gif,svg', 'max:2048'],
        ]);

        $company = $this->currentCompany($request);

        if ($request->hasFile('logo')) {
            // Upload new logo (old logo is automatically deleted by the Company model trait on update)
            $path = $request->file('logo')->store('company_logos', 'public');

            $company->update(['logo' => $path]);

            return response()->json([
                'message' => 'Logo uploaded successfully',
                'logo_url' => asset('storage/' . $path)
            ]);
        }

        return response()->json(['message' => 'No file uploaded'], 400);
    }

    public function statistics(Request $request): JsonResponse
    {
        $company = $this->currentCompany($request);

        $analytics = DB::table('card_hourly_stats')
                        ->join('cards', 'card_hourly_stats.card_id', '=', 'cards.id')
                        ->join('employees', 'cards.user_id', '=', 'employees.user_id')
                        ->where('employees.company_id', $company->id)
                        ->selectRaw('
                            COALESCE(SUM(taps), 0) as total_taps,
                            COALESCE(SUM(leads), 0) as total_leads
                        ')
                        ->first();
                        
        $profileStats = $company->settings;
        
        return response()->json([
            'message' => 'Statistics retrieved successfully',
            'data' => [
                'analytics' => [
                    'total_taps'     => (int) $analytics->total_taps,
                    'total_leads'    => (int) $analytics->total_leads,
                ],
                'counts' => [
                    'departments_count' => $company->departments()->count(),
                    'employees_count'   => $company->employees()->count(),
                ],
                'profile_stats' => [
                    'years_in_business'  => $profileStats->years_in_business ?? 0,
                    'projects_completed' => $profileStats->projects_completed ?? 0,
                    'clients_served'     => $profileStats->clients_served ?? 0,
                    'countries_served'   => $profileStats->countries_served ?? 0,
                ]
            ]
        ]);
    }



    public function updateEmployeeData(Request $request, $targetUserId)
    {
        $manager = $request->user();
        if (!$manager->employee) {
            return response()->json(['message' => 'Unauthorized: You are not a company employee.'], 403);
        }

        $companyId = $manager->employee->company_id;

        
        $request->validate([
            'fName' => 'required|string|max:50',
            'lName' => 'nullable|string|max:50',
            'phone_num' => 'nullable|string|max:20',
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($targetUserId)],            
            'position' => 'nullable|string|max:100',
            'department_id' => 'nullable|exists:departments,id',
            'status' => 'in:active,suspended,deactivated', 
            'roles' => 'nullable|string' 
        ]);

        return DB::transaction(function () use ($request, $companyId, $targetUserId) {
            
            $employeeRecord = Employee::where('user_id', $targetUserId)
                                      ->where('company_id', $companyId)
                                      ->firstOrFail(); 

            $employeeRecord->update([
                'position' => $request->position,
                'department_id' => $request->department_id,
                'status' => $request->status ?? $employeeRecord->status, 
                'roles' => $request->roles ?? $employeeRecord->roles,
            ]);

            $userRecord = $employeeRecord->user;
            
            if ($userRecord) {
                $userRecord->update([
                    'fName'     => $request->fName,
                    'lName'     => $request->lName,
                    'phone_num' => $request->phone_num,
                    'email'     => $request->email, 
                ]);
            }

            return response()->json([
                'message' => 'Employee general data updated successfully',
                'data' => [
                    'id' => $userRecord->id,
                    'name' => $userRecord->fName . ' ' . $userRecord->lName,
                    'position' => $employeeRecord->position,
                    'status' => $employeeRecord->status,
                    'company_id' => $employeeRecord->company_id
                ]
            ]);
        });
    }



    /**
     * Update Company Profile Information.
     * Route: PUT company/{id}/profile
     */
    public function update(Request $request): JsonResponse
    {
        // 1. Get the authenticated Company directly
        $company = $this->currentCompany($request); 

        // 2. Validation
        $request->validate([
            'name'           => ['sometimes', 'string', 'max:255'],
            // Ignore ID of the currently logged-in company
            'email'          => ['sometimes', 'email', 'max:255', Rule::unique('companies')->ignore($company->id)],
            'website'        => ['sometimes', 'nullable', 'url', 'max:255'],
            'password'       => ['sometimes', 'nullable', 'string', 'min:8'],
            'logo'           => ['sometimes', 'nullable', 'image', 'mimes:jpeg,png,jpg,gif', 'max:4096'],
            'employees_size' => ['sometimes', 'nullable', 'string', 'max:255'],
            'main_reason'    => ['sometimes', 'nullable', 'string', 'max:255'],
            'booked_date'    => ['sometimes', 'nullable', 'date'],

            'industry' =>   ['sometimes', 'string', 'max:255'],
            'phone_num' =>  ['sometimes', 'string', 'max:255'],
            'address' =>    ['sometimes', 'string', 'max:255'],
            'description' =>['sometimes', 'string', 'max:255'],
        ]);

        // Sign-in details (email, password) belong to the company owner account: only that
        // account may change them, and only with its current password.
        $changesEmail = $request->has('email') && strcasecmp((string) $request->email, (string) $company->email) !== 0;
        if ($request->filled('password') || $changesEmail) {
            if (! $request->user() instanceof \App\Models\Company) {
                return response()->json(['message' => 'Only the company account can change its email or password.'], 403);
            }
            $request->validate(['current_password' => ['required', 'string']]);
            if (! Hash::check($request->current_password, $company->password)) {
                return response()->json([
                    'message' => 'The current password is incorrect.',
                    'errors' => ['current_password' => ['The current password is incorrect.']],
                ], 422);
            }
        }

        // 3. Build Dynamic Update Array
        $dataToUpdate = [];

        if ($request->has('name'))           $dataToUpdate['name'] = $request->name;
        if ($request->has('email'))          $dataToUpdate['email'] = $request->email;
        if ($request->has('website'))        $dataToUpdate['website'] = $request->website;
        if ($request->has('employees_size')) $dataToUpdate['employees_size'] = $request->employees_size;
        if ($request->has('main_reason'))    $dataToUpdate['main_reason'] = $request->main_reason;
        if ($request->has('booked_date'))    $dataToUpdate['booked_date'] = $request->booked_date;
        if ($request->has('industry'))    $dataToUpdate['industry'] = $request->industry;
        if ($request->has('phone_num'))    $dataToUpdate['phone_num'] = $request->phone_num;
        if ($request->has('address'))    $dataToUpdate['address'] = $request->address;
        if ($request->has('description'))    $dataToUpdate['description'] = $request->description;

        // 4. Handle Password
        if ($request->filled('password')) {
            $dataToUpdate['password'] = Hash::make($request->password);
        }

        // 5. Handle Logo Upload (old logo is automatically deleted by the Company model trait on update)
        if ($request->hasFile('logo')) {
            $path = $request->file('logo')->store('companies/logos', 'public');
            $dataToUpdate['logo'] = $path;
        }

        // 6. Execute Update
        if (!empty($dataToUpdate)) {
            $company->update($dataToUpdate);
        }

        // 7. Prepare Logo URL
        if ($company->logo) {
            $company->logo_url = asset('storage/' . $company->logo);
        }

        return response()->json([
            'message' => 'Company profile updated successfully',
            'data'    => $company
        ], 200);
    }

}
