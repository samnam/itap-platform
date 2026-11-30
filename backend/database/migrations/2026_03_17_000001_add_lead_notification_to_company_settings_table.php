<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            $table->json('lead_notification_emails')->nullable()->after('font');
            $table->string('lead_notification_frequency')->nullable()->after('lead_notification_emails');
            $table->time('lead_notification_daily_time')->nullable()->after('lead_notification_frequency');
            $table->boolean('lead_notification_enabled')->default(true)->after('lead_notification_daily_time');
            $table->timestamp('lead_notification_unsubscribed_at')->nullable()->after('lead_notification_enabled');
            $table->string('lead_notification_unsubscribe_token')->nullable()->unique()->after('lead_notification_unsubscribed_at');
        });
    }

    public function down(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            $table->dropColumn([
                'lead_notification_emails',
                'lead_notification_frequency',
                'lead_notification_daily_time',
                'lead_notification_enabled',
                'lead_notification_unsubscribed_at',
                'lead_notification_unsubscribe_token',
            ]);
        });
    }
};
