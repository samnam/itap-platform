<?php

namespace App\Http\Controllers;

use App\Models\CompanySetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class QrConfigController extends Controller
{
    /**
     * Read config from company settings (merge stored JSON with defaults).
     */
    private function readConfig(Request $request): array
    {
        $company = $this->currentCompany($request);
        $settings = $company->settings()->firstOrCreate([]);
        return $settings->getMergedQrConfig();
    }

    /**
     * Write config to company settings.
     */
    private function writeConfig(Request $request, array $config): void
    {
        $company = $this->currentCompany($request);
        $settings = $company->settings()->firstOrCreate([]);
        $settings->update(['qr_config' => $config]);
    }

    /**
     * Validation rules for QR config.
     */
    private function validationRules(): array
    {
        $dotTypes = ['dots', 'rounded', 'classy', 'classy-rounded', 'square', 'extra-rounded'];
        $cornerSquareTypes = ['dot', 'square', 'extra-rounded', 'rounded', 'dots', 'classy', 'classy-rounded'];
        $cornerDotTypes = ['dot', 'square', 'rounded', 'dots', 'classy', 'classy-rounded', 'extra-rounded'];

        return [
            'width' => 'nullable|integer|min:100|max:1000',
            'height' => 'nullable|integer|min:100|max:1000',
            'shape' => 'nullable|string|in:square,circle',
            'margin' => 'nullable|integer|min:0|max:50',
            'dotsOptions' => 'nullable|array',
            'dotsOptions.color' => 'nullable|string',
            'dotsOptions.type' => 'nullable|string|in:' . implode(',', $dotTypes),
            'dotsOptions.roundSize' => 'nullable|boolean',
            'dotsOptions.gradient' => 'nullable|array',
            'cornersSquareOptions' => 'nullable|array',
            'cornersSquareOptions.color' => 'nullable|string',
            'cornersSquareOptions.type' => 'nullable|string|in:' . implode(',', $cornerSquareTypes),
            'cornersSquareOptions.gradient' => 'nullable|array',
            'cornersDotOptions' => 'nullable|array',
            'cornersDotOptions.color' => 'nullable|string',
            'cornersDotOptions.type' => 'nullable|string|in:' . implode(',', $cornerDotTypes),
            'cornersDotOptions.gradient' => 'nullable|array',
            'backgroundOptions' => 'nullable|array',
            'backgroundOptions.color' => 'nullable|string',
            'backgroundOptions.round' => 'nullable|numeric|min:0',
            'backgroundOptions.gradient' => 'nullable|array',
        ];
    }

    /**
     * GET /company/settings/qr-config — Retrieve current QR code config.
     */
    public function show(Request $request): JsonResponse
    {
        $config = $this->readConfig($request);
        return response()->json(['config' => $config]);
    }

    /**
     * PUT /company/settings/qr-config — Update QR code config.
     */
    public function update(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), $this->validationRules());
        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 400);
        }

        $current = $this->readConfig($request);
        $input = $request->only([
            'width', 'height', 'shape', 'margin',
            'dotsOptions', 'cornersSquareOptions', 'cornersDotOptions', 'backgroundOptions',
        ]);

        // Merge: top-level keys replace; nested options merge
        $updated = $current;
        foreach (['width', 'height', 'shape', 'margin'] as $key) {
            if (array_key_exists($key, $input) && $input[$key] !== null) {
                $updated[$key] = $input[$key];
            }
        }
        foreach (['dotsOptions', 'cornersSquareOptions', 'cornersDotOptions', 'backgroundOptions'] as $key) {
            if (!empty($input[$key]) && is_array($input[$key])) {
                $updated[$key] = array_merge($updated[$key] ?? [], $input[$key]);
            }
        }

        $this->writeConfig($request, $updated);

        return response()->json([
            'message' => 'QR config updated successfully',
            'config' => $updated,
        ]);
    }
}
