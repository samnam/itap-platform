<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LeadNotificationController extends Controller
{
    /**
     * Get lead notification settings.
     */
    public function show(Request $request): JsonResponse
    {
        $company = $this->resolveCompany($request);
        $settings = $company->settings()->firstOrCreate([]);

        $unsubscribeUrl = $settings->lead_notification_unsubscribe_token
            ? url('/newsletter/unsubscribe/' . $settings->lead_notification_unsubscribe_token)
            : null;

        return response()->json([
            'emails' => $settings->lead_notification_emails ?? [],
            'frequency' => $settings->lead_notification_frequency,
            'daily_time' => $settings->lead_notification_daily_time
                ? (string) \Carbon\Carbon::parse($settings->lead_notification_daily_time)->format('H:i')
                : null,
            'enabled' => (bool) $settings->lead_notification_enabled,
            'unsubscribed_at' => $settings->lead_notification_unsubscribed_at?->toIso8601String(),
            'unsubscribe_url' => $unsubscribeUrl,
        ]);
    }

    /**
     * Update lead notification settings.
     */
    public function update(Request $request): JsonResponse
    {
        $company = $this->resolveCompany($request);

        $rules = [
            'emails' => 'required|array',
            'emails.*' => 'required|email',
            'frequency' => 'required|in:instant,hourly,daily',
            'daily_time' => 'required_if:frequency,daily|nullable|date_format:H:i',
            'enabled' => 'sometimes|boolean',
        ];

        $validated = $request->validate($rules);

        if (count($validated['emails']) > 10) {
            return response()->json(['message' => 'Maximum 10 email addresses allowed.'], 422);
        }

        DB::transaction(function () use ($company, $validated) {
            $settings = $company->settings()->firstOrCreate([]);

            $token = $settings->lead_notification_unsubscribe_token;
            if (empty($token)) {
                $token = Str::random(64);
            }

            $dailyTime = $validated['daily_time'] ?? null;
            if ($dailyTime && strlen($dailyTime) === 5) {
                $dailyTime .= ':00'; // HH:mm -> HH:mm:ss for MySQL TIME
            }

            $enabled = array_key_exists('enabled', $validated)
                ? (bool) $validated['enabled']
                : true;

            $company->settings()->updateOrCreate(
                ['company_id' => $company->id],
                [
                    'lead_notification_emails' => $validated['emails'],
                    'lead_notification_frequency' => $validated['frequency'],
                    'lead_notification_daily_time' => $dailyTime ?? null,
                    'lead_notification_enabled' => $enabled,
                    'lead_notification_unsubscribed_at' => null,
                    'lead_notification_unsubscribe_token' => $token,
                ]
            );
        });

        $settings = $company->fresh()->settings;
        $unsubscribeUrl = $settings->lead_notification_unsubscribe_token
            ? url('/newsletter/unsubscribe/' . $settings->lead_notification_unsubscribe_token)
            : null;

        return response()->json([
            'message' => 'Lead notification settings updated successfully',
            'data' => [
                'emails' => $settings->lead_notification_emails ?? [],
                'frequency' => $settings->lead_notification_frequency,
                'daily_time' => $settings->lead_notification_daily_time
                    ? (string) \Carbon\Carbon::parse($settings->lead_notification_daily_time)->format('H:i')
                    : null,
                'enabled' => (bool) $settings->lead_notification_enabled,
                'unsubscribe_url' => $unsubscribeUrl,
            ],
        ]);
    }

    /**
     * Resubscribe (clear unsubscribed_at).
     */
    public function resubscribe(Request $request): JsonResponse
    {
        $company = $this->resolveCompany($request);

        $company->settings()->updateOrCreate(
            ['company_id' => $company->id],
            [
                'lead_notification_unsubscribed_at' => null,
                'lead_notification_enabled' => true,
            ]
        );

        return response()->json(['message' => 'Successfully resubscribed to lead notifications.']);
    }

    /**
     * Resolve Company model from request (Company or User/employee).
     */
    private function resolveCompany(Request $request): Company
    {
        $user = $request->user();
        if ($user instanceof Company) {
            return $user;
        }
        if ($user instanceof User && $user->employee && $user->employee->role === 'admin') {
            return Company::findOrFail($user->employee->company_id);
        }
        abort(403, 'Unauthorized: Only Company Owners or Admins can perform this action.');
    }
}
