<?php

namespace App\Http\Controllers\Company;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\CompanyLocation;
use App\Http\Controllers\Controller;

class CompanyLocationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $this->currentCompany($request)->locations
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name'            => 'required|string|max:255',
            'is_headquarters' => 'boolean',
            'address'         => 'nullable|string',
            'city'            => 'nullable|string',
            'country'         => 'nullable|string',
            'phone'           => 'nullable|string',
        ]);

        $company = $this->currentCompany($request);

        // If marked as headquarters, unset the flag for other locations
        if ($request->is_headquarters) {
            $company->locations()->update(['is_headquarters' => false]);
        }

        $location = $company->locations()->create($request->all());

        return response()->json([
            'message' => 'Location added successfully',
            'data'    => $location
        ]);
    }

    public function update(Request $request, $id): JsonResponse
    {
        $location = $this->currentCompany($request)->locations()->findOrFail($id);

        $validated = $request->validate([
            'name'            => 'sometimes|string|max:255',
            'is_headquarters' => 'boolean',
            'address'         => 'nullable|string',
            'city'            => 'nullable|string',
            'country'         => 'nullable|string',
            'phone'           => 'nullable|string',
        ]);

        // Handle headquarters logic during update
        if ($request->has('is_headquarters') && $request->is_headquarters) {
            $this->currentCompany($request)->locations()
                ->where('id', '!=', $id)
                ->update(['is_headquarters' => false]);
        }

        // Only validated fields: company_id must never come from the request.
        $location->update($validated);

        return response()->json([
            'message' => 'Location updated successfully',
            'data'    => $location
        ]);
    }

    public function destroy(Request $request, $id): JsonResponse
    {
        $this->currentCompany($request)->locations()->findOrFail($id)->delete();
        return response()->json(['message' => 'Location deleted successfully']);
    }
}