<?php

namespace App\Http\Controllers\Company;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\CompanyCertification;
use App\Http\Controllers\Controller;

class CompanyCertificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $this->currentCompany($request)->certifications
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'issuing_organization' => 'nullable|string|max:255',
            'issue_date' => 'nullable|date',
            'credential_url' => 'nullable|url',
            'image' => 'nullable|image|max:2048',
        ]);

        $data = $request->except('image');
        $data['company_id'] = $this->currentCompany($request)->id;

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('companies/certifications', 'public');
        }

        $cert = CompanyCertification::create($data);

        return response()->json(['message' => 'Certification added', 'data' => $cert]);
    }

    public function destroy(Request $request, $id): JsonResponse
    {
        $cert = $this->currentCompany($request)->certifications()->findOrFail($id);

        // Image is automatically deleted by the CompanyCertification model trait on delete
        $cert->delete();
        return response()->json(['message' => 'Certification deleted']);
    }
}