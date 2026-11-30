<?php

namespace App\Http\Controllers\Company;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\CompanyService;
use App\Http\Controllers\Controller;

class CompanyServiceController extends Controller
{
    /**
     * List all services.
     */
    public function index(Request $request): JsonResponse
    {
        $services = $this->currentCompany($request)
                          ->services()
                          ->orderBy('sort_order', 'asc')
                          ->get();
        return response()->json([
            'data' => $services
        ]);
    }

    /**
     * Add a new service.
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name'               => 'required|string|max:255',
            'category'           => 'nullable|string|max:100',
            'description'        => 'nullable|string',
            'price'              => 'nullable|numeric',
            'image'              => 'nullable|image|max:2048', // Max 2MB
            'call_to_action_url' => 'nullable|url',
            'is_active'          => 'nullable|boolean',
        ]);
        $data = $request->except('image');
        $data['company_id'] = $this->currentCompany($request)->id;

        // Upload image
        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('companies/services', 'public');
        }

        $maxOrder = CompanyService::where('company_id', $data['company_id'])->max('sort_order');
        $data['sort_order'] = is_null($maxOrder) ? 0 : $maxOrder + 1;

        $service = CompanyService::create($data);

        return response()->json([
            'message' => 'Service added successfully',
            'data'    => $service
        ]);
    }

    /**
     * Update a service.
     */
    public function update(Request $request, $id): JsonResponse
    {
        $service = $this->currentCompany($request)->services()->findOrFail($id);

        $request->validate([
            'name'               => 'sometimes|string|max:255',
            'category'           => 'nullable|string|max:100',
            'description'        => 'nullable|string',
            'price'              => 'nullable|numeric',
            'image'              => 'nullable|image|max:2048',
            'is_active'          => 'nullable|boolean',
            'call_to_action_url' => 'nullable|url',
        ]);

        $data = $request->except('image');

        // Old image is automatically deleted by the CompanyService model trait on update
        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('companies/services', 'public');
        }

        $service->update($data);

        return response()->json([
            'message' => 'Service updated successfully',
            'data'    => $service
        ]);
    }

    /**
     * Delete a service.
     */
    public function destroy(Request $request, $id): JsonResponse
    {
        $service = $this->currentCompany($request)->services()->findOrFail($id);
        $deletedSortOrder = $service->sort_order;
        $companyId = $service->company_id;

        // Image is automatically deleted by the CompanyService model trait on delete
        $service->delete();

        CompanyService::where('company_id', $companyId)
                      ->where('sort_order', '>', $deletedSortOrder)
                      ->decrement('sort_order');

        return response()->json(['message' => 'Service deleted successfully']);
    }

    /**
     * Reorder services.
     */
    public function reorder(Request $request): JsonResponse
    {
        $request->validate(['ids' => 'required|array']);

        foreach ($request->ids as $index => $id) {
            $this->currentCompany($request)->services()->where('id', $id)->update(['sort_order' => $index]);
        }

        return response()->json(['message' => 'Order updated successfully']);
    }
}