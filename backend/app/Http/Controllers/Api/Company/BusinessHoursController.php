<?php

namespace App\Http\Controllers\Api\Company;

use App\Models\BusinessHour;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BusinessHoursController extends CompanyController
{
    /** GET /api/company/business-hours -> {success, data: [{day, start_time, end_time, break_start, break_end, is_closed}]} */
    public function index(Request $request): JsonResponse
    {
        $hours = $this->company($request)->businessHours->sortBy(fn ($h) => array_search($h->day, BusinessHour::DAYS, true))->values();

        return response()->json(['success' => true, 'data' => $hours]);
    }

    /** POST /api/company/business-hours {hours: [...]} replaces the week. */
    public function store(Request $request): JsonResponse
    {
        $time = ['nullable', 'date_format:H:i'];
        $data = $request->validate([
            'hours' => ['required', 'array', 'max:7'],
            'hours.*.day' => ['required', Rule::in(BusinessHour::DAYS), 'distinct'],
            'hours.*.start_time' => $time,
            'hours.*.end_time' => $time,
            'hours.*.break_start' => $time,
            'hours.*.break_end' => $time,
            'hours.*.is_closed' => ['boolean'],
        ]);
        $company = $this->company($request);

        DB::transaction(function () use ($company, $data) {
            $company->businessHours()->delete();
            foreach ($data['hours'] as $h) {
                $closed = (bool) ($h['is_closed'] ?? false);
                $company->businessHours()->create([
                    'day' => $h['day'],
                    'is_closed' => $closed,
                    'start_time' => $closed ? null : ($h['start_time'] ?? null),
                    'end_time' => $closed ? null : ($h['end_time'] ?? null),
                    'break_start' => $closed ? null : ($h['break_start'] ?? null),
                    'break_end' => $closed ? null : ($h['break_end'] ?? null),
                ]);
            }
        });

        return $this->index($request);
    }
}
