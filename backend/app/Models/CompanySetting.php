<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CompanySetting extends Model
{
    use HasFactory;

    /** Secrets stay server-side; the settings screen gets `google_business_api_key_set` instead. */
    protected $hidden = ['google_business_api_key', 'lead_notification_unsubscribe_token'];

    protected $appends = ['google_business_api_key_set'];

    public function getGoogleBusinessApiKeySetAttribute(): bool
    {
        return ! empty($this->attributes['google_business_api_key'] ?? null);
    }

    protected $fillable = [
        'company_id',
        'statistics', // JSON field
        'google_business_enabled',
        'google_business_api_key',
        'linkedin_enabled',
        'webhook_url',
        'meta_title',
        'meta_description',
        'keywords',

        
        'logo',
        'template',
        'primary_color',
        'secondary_color',
        'font',

        // Lead notification newsletter
        'lead_notification_emails',
        'lead_notification_frequency',
        'lead_notification_daily_time',
        'lead_notification_enabled',
        'lead_notification_unsubscribed_at',
        'lead_notification_unsubscribe_token',
        'lead_notification_last_summary_sent_at',
        'qr_config',
    ];

    protected $casts = [
        'statistics'              => 'array', // Auto-cast JSON to array
        'qr_config'               => 'array',
        'google_business_enabled' => 'boolean',
        'linkedin_enabled'        => 'boolean',
        'lead_notification_emails' => 'array',
        'lead_notification_enabled' => 'boolean',
        'lead_notification_unsubscribed_at' => 'datetime',
        'lead_notification_last_summary_sent_at' => 'datetime',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Default QR config (baseline before customization).
     */
    public static function defaultQrConfig(): array
    {
        return [
            'width' => 480,
            'height' => 480,
            'shape' => 'square',
            'margin' => 0,
            'dotsOptions' => [
                'color' => '#000000',
                'type' => 'extra-rounded',
            ],
            'backgroundOptions' => [
                'color' => 'transparent',
            ],
            'cornersSquareOptions' => [
                'type' => 'extra-rounded',
                'color' => '#000000',
            ],
            'cornersDotOptions' => [
                'type' => 'dot',
                'color' => '#000000',
            ],
        ];
    }

    /**
     * Get merged QR config (stored + defaults).
     */
    public function getMergedQrConfig(): array
    {
        $stored = $this->qr_config;
        if (!is_array($stored)) {
            return self::defaultQrConfig();
        }
        return array_merge(self::defaultQrConfig(), $stored);
    }
}