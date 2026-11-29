<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompanySetting extends Model
{
    protected $primaryKey = 'company_id';

    public $incrementing = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'qr_config' => 'array',
            'lead_notification_emails' => 'array',
            'lead_notifications_enabled' => 'boolean',
            'lead_notifications_unsubscribed_at' => 'datetime',
        ];
    }
}
