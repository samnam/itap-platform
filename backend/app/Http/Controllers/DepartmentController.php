<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Department;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Traits\ResolvesCompany; 

use App\Imports\DepartmentsImport; 
use App\Exports\DepartmentsExport;
use Maatwebsite\Excel\Facades\Excel;

class DepartmentController extends Controller
{
    use ResolvesCompany; 

    public function index(Request $request): JsonResponse
    {
        $companyId = $this->getCompanyIdForUser($request->user());
        
        $departments = Department::where('company_id', $companyId)->get();
        return response()->json(['data' => $departments]);
    }

    
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:255'],
            'members' => ['nullable'],
            'status' => ['required', 'string', 'max:255'],
        ]);

        $companyId = $this->getCompanyIdForUser($request->user());

        $is_exist = Department::where('name', $request->name)
                              ->where('company_id', $companyId) 
                              ->first();

        if($is_exist){
            return response()->json(['message' => 'This Department Already EXISTS'], 400);
        }

        $department = Department::create([
            'company_id'  => $companyId,
            'name'        => $request->name,
            'description' => $request->description,
            'members'     => 0,
            'status'      => $request->status ?? 'active',
        ]);

        return response()->json([
            'message' => 'Department created successfully',
            'data' => $department
        ], 201);
    }

    /**
     * Update an existing department.
     * PUT /company/departments/{id}
     */
    public function update(Request $request, $id): JsonResponse
    {
        $companyId = $this->getCompanyIdForUser($request->user());

        // Check uniqueness excluding current department
        $is_exist = Department::where('name', $request->name)
                              ->where('company_id', $companyId)
                              ->where('id', '!=', $id)
                              ->first();

        if($is_exist){
            return response()->json(['message' => 'This Department Name Already EXISTS'], 400);
        }

        // 2. Find the department AND ensure it belongs to this company
        $department = Department::where('id', $id)
                                ->where('company_id', $companyId)
                                ->first();

        if (!$department) {
            return response()->json(['message' => 'Department not found'], 404);
        }

        // 3. Validate
        $validatedData = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'description' => ['sometimes', 'string', 'max:255'],
            'status' => ['sometimes', 'string', 'max:255'],
        ]);

        // 4. Update
        $department->update($validatedData);

        return response()->json([
            'message' => 'Department updated successfully',
            'data' => $department
        ], 200); 
    }


    /**
     * Delete a department.
     * DELETE /company/departments/{id}
     */
    public function destroy(Request $request, $id): JsonResponse
    {
        $companyId = $this->getCompanyIdForUser($request->user());

        // 1. Find the department and ensure ownership
        $department = Department::where('id', $id)
                                ->where('company_id', $companyId)
                                ->first();

        if (!$department) {
            return response()->json(['message' => 'Department not found'], 404);
        }

        // 2. Safety Step: Unassign employees
        Employee::where('department_id', $id)->update(['department_id' => null]);

        // 3. Delete the department
        $department->delete();

        return response()->json(['message' => 'Department deleted successfully']);
    }


    // --- Excel Methods ---

    /**
     * IMPORT DEPARTMENTS
     */
    public function import(Request $request): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'mimes:xlsx,xls,csv', 'max:2048'],
        ]);

        $companyId = $this->getCompanyIdForUser($request->user());
        if (!$companyId) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        try {
            $import = new DepartmentsImport($companyId);
            
            Excel::import($import, $request->file('file'));
            
            $skipped = $import->skippedDepartments;

            if (count($skipped) > 0) {
                return response()->json([
                    'message' => 'Import completed with skipped items.',
                    'skipped_count' => count($skipped),
                    'skipped_names' => $skipped 
                ], 200); 
            }
            
            return response()->json(['message' => 'All departments imported successfully']);

        } catch (\Maatwebsite\Excel\Validators\ValidationException $e) {
            return response()->json(['message' => 'Validation Error', 'errors' => $e->failures()], 422);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * EXPORT DEPARTMENTS
     */
    public function export(Request $request)
    {
        // 1. Get Company ID
        $companyId = $this->getCompanyIdForUser($request->user());
        
        if (!$companyId) {
            return response()->json(['message' => 'Unauthorized: Could not determine company identity.'], 403);
        }

        // 2. Determine Format
        $format = strtolower($request->input('format', 'xlsx'));

        if ($format === 'csv') {
            $fileName = 'departments.csv';
            $writerType = \Maatwebsite\Excel\Excel::CSV;
        } else {
            $fileName = 'departments.xlsx';
            $writerType = \Maatwebsite\Excel\Excel::XLSX;
        }
        
        // 3. Download
        return Excel::download(new DepartmentsExport($companyId), $fileName, $writerType);
    }
}