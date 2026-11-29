<?php

namespace App\Http\Controllers\Api\Company;

use App\Models\CompanyLocation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LocationController extends CompanyController
{
    public function index(Request $request): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $this->company($request)->locations()->orderByDesc('headquarters')->orderBy('id')->get()]);
    }

    public function store(Request $request): JsonResponse
    {
        $location = DB::transaction(fn () => $this->save($request, new CompanyLocation(['company_id' => $this->company($request)->id])));

        return response()->json(['success' => true, 'message' => 'Location created', 'data' => $location], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $location = $this->company($request)->locations()->findOrFail($id);

        return response()->json(['success' => true, 'message' => 'Location updated', 'data' => DB::transaction(fn () => $this->save($request, $location))]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $this->company($request)->locations()->findOrFail($id)->delete();

        return response()->json(['success' => true, 'message' => 'Location deleted']);
    }

    private function save(Request $request, CompanyLocation $location): CompanyLocation
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'country' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
            'headquarters' => ['boolean'],
        ]);

        // Only one headquarters per company.
        if (! empty($data['headquarters'])) {
            CompanyLocation::where('company_id', $location->company_id)->where('id', '!=', $location->id ?? 0)->update(['headquarters' => false]);
        }
        $location->fill($data)->save();

        return $location;
    }
}
