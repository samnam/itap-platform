<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\BusinessHour;

class BusinessHourController extends Controller
{
    /**
     * Display business hours.
     */
    public function index(Request $request): JsonResponse
    {
        // Retrieve business hours
        $hours = $this->currentCompany($request)->businessHours;
        
        return response()->json([
            'data' => $hours
        ]);
    }

    /**
     * Update business hours (Batch update for 7 days).
     */
    public function update(Request $request): JsonResponse
    {
        $request->validate([
            'hours' => ['required', 'array', 'min:7', 'max:7'],
            'hours.*.day' => ['required', 'in:sunday,monday,tuesday,wednesday,thursday,friday,saturday'],
            
            // Business hours
            'hours.*.start_time' => ['nullable', 'date_format:H:i'],
            'hours.*.end_time'   => ['nullable', 'date_format:H:i', 'after:hours.*.start_time'],
            
            // Break hours (must be within working hours)
            'hours.*.break_start' => ['nullable', 'date_format:H:i', 'after:hours.*.start_time'],
            'hours.*.break_end'   => ['nullable', 'date_format:H:i', 'after:hours.*.break_start', 'before:hours.*.end_time'],
            
            'hours.*.is_closed' => ['required', 'boolean'],
        ]);

        $company = $this->currentCompany($request);

        foreach ($request->hours as $hourData) {
            BusinessHour::updateOrCreate(
                [
                    'company_id' => $company->id,
                    'day' => $hourData['day']
                ],
                [
                    'start_time'  => $hourData['start_time'],
                    'end_time'    => $hourData['end_time'],
                    'break_start' => $hourData['break_start'] ?? null,
                    'break_end'   => $hourData['break_end'] ?? null,
                    'is_closed'   => $hourData['is_closed']
                ]
            );
        }

        return response()->json([
            'message' => 'Business hours updated successfully',
            'data' => $company->businessHours()->get()
        ]);
    }
}