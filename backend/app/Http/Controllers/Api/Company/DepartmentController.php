<?php

namespace App\Http\Controllers\Api\Company;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DepartmentController extends CompanyController
{
    public function index(Request $request): JsonResponse
    {
        $term = trim((string) $request->input('search', ''));
        $departments = $this->company($request)->departments()->withCount('employees')
            ->when($term !== '', fn ($q) => $q->where('name', 'like', "%$term%"))
            ->orderBy('name')->get();

        return response()->json(['success' => true, 'data' => $departments]);
    }

    public function store(Request $request): JsonResponse
    {
        $company = $this->company($request);
        $data = $request->validate($this->rules($company->id));

        return response()->json(['success' => true, 'message' => 'Department created', 'data' => $company->departments()->create($data)->loadCount('employees')], 201);
    }

    /** PUT /api/company/departments/{id}: full edit, or just {status}. */
    public function update(Request $request, int $id): JsonResponse
    {
        $company = $this->company($request);
        $department = $company->departments()->findOrFail($id);
        $rules = $this->rules($company->id, $id);
        $rules['name'][0] = 'sometimes';
        $department->update($request->validate($rules));

        return response()->json(['success' => true, 'message' => 'Department updated', 'data' => $department->loadCount('employees')]);
    }

    /** Employees in a deleted department stay in the company with no department. */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $this->company($request)->departments()->findOrFail($id)->delete();

        return response()->json(['success' => true, 'message' => 'Department deleted']);
    }

    /** POST /api/company/departments/import (multipart `file`: CSV with header name,description,status) */
    public function import(Request $request): JsonResponse
    {
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:2048']]);
        $company = $this->company($request);

        $handle = fopen($request->file('file')->getRealPath(), 'r');
        $header = array_map(fn ($h) => strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $h))), fgetcsv($handle) ?: []);
        if (! in_array('name', $header, true)) {
            return response()->json(['message' => 'The CSV must have a "name" column.', 'errors' => ['file' => ['Missing "name" column.']]], 422);
        }

        $created = $updated = 0;
        $skipped = [];
        DB::transaction(function () use ($handle, $header, $company, &$created, &$updated, &$skipped) {
            $line = 1;
            while (($row = fgetcsv($handle)) !== false) {
                $line++;
                $r = array_combine($header, array_pad(array_slice($row, 0, count($header)), count($header), null));
                $name = trim((string) ($r['name'] ?? ''));
                if ($name === '' || mb_strlen($name) > 255) {
                    $skipped[] = $line;

                    continue;
                }
                $status = strtolower(trim((string) ($r['status'] ?? 'active')));
                $dept = $company->departments()->updateOrCreate(['name' => $name], [
                    'description' => ($r['description'] ?? null) ?: null,
                    'status' => in_array($status, ['active', 'inactive'], true) ? $status : 'active',
                ]);
                $dept->wasRecentlyCreated ? $created++ : $updated++;
            }
        });
        fclose($handle);

        return response()->json([
            'success' => true,
            'message' => "Imported: $created created, $updated updated".($skipped ? ', '.count($skipped).' skipped' : '').'.',
            'created' => $created, 'updated' => $updated, 'skipped_lines' => $skipped,
        ]);
    }

    /** GET /api/company/departments/export -> CSV download */
    public function export(Request $request): StreamedResponse
    {
        $departments = $this->company($request)->departments()->withCount('employees')->orderBy('name')->get();

        return response()->streamDownload(function () use ($departments) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM so Excel opens Arabic text correctly
            fputcsv($out, ['name', 'description', 'status', 'employees_count']);
            foreach ($departments as $d) {
                fputcsv($out, [$d->name, $d->description, $d->status, $d->employees_count]);
            }
            fclose($out);
        }, 'departments-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function rules(int $companyId, ?int $ignoreId = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('departments')->where('company_id', $companyId)->ignore($ignoreId)],
            'description' => ['nullable', 'string', 'max:2000'],
            'status' => ['sometimes', 'in:active,inactive'],
        ];
    }
}
