<?php

namespace App\Http\Controllers\Api\Company;

use App\Models\CompanyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ServiceController extends CompanyController
{
    public function index(Request $request): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $this->company($request)->services]);
    }

    /** POST /api/company/services (multipart, optional `image`) */
    public function store(Request $request): JsonResponse
    {
        $company = $this->company($request);
        $service = new CompanyService(['company_id' => $company->id, 'sort_order' => (int) $company->services()->max('sort_order') + 1]);

        return response()->json(['success' => true, 'message' => 'Service created', 'data' => $this->save($request, $service)], 201);
    }

    /** POST /api/company/services/{id} (multipart update; legacy uses POST for file uploads) */
    public function update(Request $request, int $id): JsonResponse
    {
        $service = $this->company($request)->services()->findOrFail($id);

        return response()->json(['success' => true, 'message' => 'Service updated', 'data' => $this->save($request, $service)]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $service = $this->company($request)->services()->findOrFail($id);
        if ($service->image) {
            Storage::disk('public')->delete($service->image);
        }
        $service->delete();

        return response()->json(['success' => true, 'message' => 'Service deleted']);
    }

    /** POST /api/company/services/reorder {ids: [..] } or {order: [{id, sort_order}]} */
    public function reorder(Request $request): JsonResponse
    {
        $data = $request->validate([
            'ids' => ['required_without:order', 'array'], 'ids.*' => ['integer'],
            'order' => ['required_without:ids', 'array'], 'order.*.id' => ['required_with:order', 'integer'], 'order.*.sort_order' => ['required_with:order', 'integer'],
        ]);
        $company = $this->company($request);
        $pairs = isset($data['ids'])
            ? collect($data['ids'])->mapWithKeys(fn ($id, $i) => [$id => $i])
            : collect($data['order'])->mapWithKeys(fn ($o) => [$o['id'] => $o['sort_order']]);

        DB::transaction(fn () => $pairs->each(fn ($pos, $id) => $company->services()->whereKey($id)->update(['sort_order' => $pos])));

        return $this->index($request);
    }

    private function save(Request $request, CompanyService $service): CompanyService
    {
        $data = $request->validate([
            'name' => [$service->exists ? 'sometimes' : 'required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'call_to_action_url' => ['nullable', 'url', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
            'image' => ['nullable', 'image', 'max:5120'],
            'remove_image' => ['nullable', 'boolean'],
        ]);

        if ($request->hasFile('image') || $request->boolean('remove_image')) {
            if ($service->image) {
                Storage::disk('public')->delete($service->image);
            }
            $service->image = $request->hasFile('image') ? $request->file('image')->store("companies/{$service->company_id}/services", 'public') : null;
        }
        unset($data['image'], $data['remove_image']);
        $service->fill($data)->save();

        return $service->fresh();
    }
}
