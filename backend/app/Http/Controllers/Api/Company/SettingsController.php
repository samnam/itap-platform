<?php

namespace App\Http\Controllers\Api\Company;

use App\Models\Company;
use App\Support\Storage as ItapStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class SettingsController extends CompanyController
{
    private const HEX = ['regex:/^#[0-9A-Fa-f]{6}$/'];

    /** GET /api/company/settings/branding -> {success, data: {logo_url, cover_url, branding: {...}}} */
    public function branding(Request $request): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $this->brandingPayload($this->company($request))]);
    }

    /** POST /api/company/settings/branding (multipart: template, primary_color, secondary_color, font, logo | remove_logo) */
    public function updateBranding(Request $request): JsonResponse
    {
        $data = $request->validate([
            'template' => ['sometimes', 'string', 'in:classic,modern,minimal,photoOverlay,cover,card'],
            'primary_color' => ['sometimes', 'string', ...self::HEX],
            'secondary_color' => ['sometimes', 'string', ...self::HEX],
            'font' => ['sometimes', 'string', 'max:64'],
            'logo' => ['nullable', 'image', 'max:5120'],
            'remove_logo' => ['nullable', 'boolean'],
            'cover' => ['nullable', 'image', 'max:10240'],
        ]);
        $company = $this->company($request);
        $settings = $company->settingsOrDefault();

        if ($request->hasFile('logo') || $request->boolean('remove_logo')) {
            $this->deleteLocal($company->getRawOriginal('logo'));
            $company->update(['logo' => $request->hasFile('logo') ? $request->file('logo')->store('companies/logos', 'public') : null]);
        }
        if ($request->hasFile('cover')) {
            $this->deleteLocal($settings->cover);
            $settings->cover = $request->file('cover')->store("companies/{$company->id}", 'public');
        }
        $settings->fill(collect($data)->only(['template', 'primary_color', 'secondary_color', 'font'])->all())->save();

        return response()->json(['success' => true, 'message' => 'Branding updated', 'data' => $this->brandingPayload($company->fresh())]);
    }

    /** GET /api/company/settings/qr-config -> {config} */
    public function qrConfig(Request $request): JsonResponse
    {
        return response()->json(['success' => true, 'config' => $this->company($request)->settingsOrDefault()->qr_config ?? (object) []]);
    }

    /** PUT /api/company/settings/qr-config -> {message, config}. Validation errors use 400 like the legacy API. */
    public function updateQrConfig(Request $request): JsonResponse
    {
        $color = ['nullable', 'string', ...self::HEX];
        $v = Validator::make($request->all(), [
            'width' => ['required', 'integer', 'between:100,1000'],
            'height' => ['required', 'integer', 'between:100,1000'],
            'margin' => ['nullable', 'integer', 'between:0,50'],
            'shape' => ['nullable', 'in:square,circle'],
            'dotsOptions' => ['nullable', 'array'], 'dotsOptions.color' => $color, 'dotsOptions.type' => ['nullable', 'string', 'max:32'],
            'cornersSquareOptions' => ['nullable', 'array'], 'cornersSquareOptions.color' => $color, 'cornersSquareOptions.type' => ['nullable', 'string', 'max:32'],
            'cornersDotOptions' => ['nullable', 'array'], 'cornersDotOptions.color' => $color, 'cornersDotOptions.type' => ['nullable', 'string', 'max:32'],
            'backgroundOptions' => ['nullable', 'array'], 'backgroundOptions.color' => $color,
        ]);
        if ($v->fails()) {
            return response()->json(['message' => 'Validation failed', 'errors' => $v->errors()], 400);
        }

        $config = collect($v->validated())->only(['width', 'height', 'margin', 'shape', 'dotsOptions', 'cornersSquareOptions', 'cornersDotOptions', 'backgroundOptions'])->all();
        $this->company($request)->settingsOrDefault()->update(['qr_config' => $config]);

        return response()->json(['success' => true, 'message' => 'QR config updated successfully.', 'config' => $config]);
    }

    /** GET /api/company/leads/notification-settings (owners/admins) */
    public function leadNotifications(Request $request): JsonResponse
    {
        return response()->json($this->leadPayload($this->company($request)));
    }

    /** PUT /api/company/leads/notification-settings {emails[], frequency, daily_time, enabled} */
    public function updateLeadNotifications(Request $request): JsonResponse
    {
        $data = $request->validate([
            'emails' => ['required', 'array', 'min:1', 'max:10'],
            'emails.*' => ['required', 'email:rfc', 'distinct'],
            'frequency' => ['required', 'in:instant,daily'],
            'daily_time' => ['required_if:frequency,daily', 'nullable', 'date_format:H:i'],
            'enabled' => ['boolean'],
        ]);

        $this->company($request)->settingsOrDefault()->update([
            'lead_notification_emails' => array_values($data['emails']),
            'lead_notification_frequency' => $data['frequency'],
            'lead_notification_daily_time' => $data['frequency'] === 'daily' ? $data['daily_time'] : null,
            'lead_notifications_enabled' => $data['enabled'] ?? true,
        ]);

        return response()->json(['message' => 'Lead notification settings updated successfully.'] + $this->leadPayload($this->company($request)));
    }

    /** POST /api/company/leads/notification-settings/resubscribe */
    public function resubscribe(Request $request): JsonResponse
    {
        $this->company($request)->settingsOrDefault()->update(['lead_notifications_unsubscribed_at' => null, 'lead_notifications_enabled' => true]);

        return response()->json(['message' => 'Successfully resubscribed to lead notifications.'] + $this->leadPayload($this->company($request)));
    }

    private function brandingPayload(Company $company): array
    {
        $s = $company->settingsOrDefault();
        $branding = ['template' => $s->template, 'primary_color' => $s->primary_color, 'secondary_color' => $s->secondary_color, 'font' => $s->font];

        return ['logo_url' => $company->logo_url, 'cover_url' => ItapStorage::url($s->cover), 'branding' => $branding] + $branding;
    }

    private function leadPayload(Company $company): array
    {
        $s = $company->settingsOrDefault()->fresh();

        return [
            'emails' => $s->lead_notification_emails ?? array_values(array_filter([$company->email])),
            'frequency' => $s->lead_notification_frequency,
            'daily_time' => $s->lead_notification_daily_time,
            'enabled' => $s->lead_notifications_enabled,
            'unsubscribed_at' => $s->lead_notifications_unsubscribed_at?->toISOString(),
        ];
    }

    private function deleteLocal(?string $path): void
    {
        if ($path && ! preg_match('#^https?://#', $path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
