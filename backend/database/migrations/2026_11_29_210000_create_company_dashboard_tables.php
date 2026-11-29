<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Company dashboard: profile extras, team, content, settings, leads and analytics events. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            $table->text('description')->nullable()->after('name');
            $table->string('status', 16)->default('active')->after('description'); // active | inactive
        });

        Schema::table('employees', function (Blueprint $table) {
            $table->string('slug')->nullable()->unique()->after('department_id');
            $table->string('organization')->nullable()->after('position');
            $table->text('profile_short_description')->nullable()->after('organization');
        });

        Schema::create('company_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('address')->nullable();
            $table->string('city')->nullable();
            $table->string('country')->nullable();
            $table->string('phone', 32)->nullable();
            $table->boolean('headquarters')->default(false);
            $table->timestamps();
        });

        Schema::create('company_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('category')->nullable();
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2)->nullable();
            $table->string('image')->nullable();
            $table->string('call_to_action_url')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('company_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('type', 16); // photo | video | document
            $table->string('path');
            $table->string('name');
            $table->string('mime', 128)->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->timestamps();
        });

        Schema::create('business_hours', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('day', 10); // monday..sunday
            $table->string('start_time', 5)->nullable();
            $table->string('end_time', 5)->nullable();
            $table->string('break_start', 5)->nullable();
            $table->string('break_end', 5)->nullable();
            $table->boolean('is_closed')->default(false);
            $table->timestamps();
            $table->unique(['company_id', 'day']);
        });

        Schema::create('company_settings', function (Blueprint $table) {
            $table->foreignId('company_id')->primary()->constrained()->cascadeOnDelete();
            $table->string('template', 32)->default('classic');
            $table->string('primary_color', 7)->default('#000000');
            $table->string('secondary_color', 7)->default('#000000');
            $table->string('font', 64)->default('Inter');
            $table->string('cover')->nullable();
            $table->json('qr_config')->nullable();
            $table->json('lead_notification_emails')->nullable();
            $table->string('lead_notification_frequency', 8)->default('instant'); // instant | daily
            $table->string('lead_notification_daily_time', 5)->nullable();
            $table->boolean('lead_notifications_enabled')->default(true);
            $table->timestamp('lead_notifications_unsubscribed_at')->nullable();
            $table->timestamps();
        });

        // Leads captured from public profiles ("share back" form).
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('card_id')->nullable()->constrained('cards')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // card owner
            $table->foreignId('company_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone', 32)->nullable();
            $table->string('company')->nullable();
            $table->text('notes')->nullable();
            $table->string('connected_with')->nullable();
            $table->string('connected_email')->nullable();
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->string('city')->nullable();
            $table->string('country', 2)->nullable();
            $table->timestamps();
            $table->index(['company_id', 'created_at']);
        });

        // One row per profile interaction; source of all analytics (taps, views, saves, devices, regions).
        Schema::create('card_events', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('card_id')->nullable()->constrained('cards')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete(); // card owner
            $table->foreignId('company_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('event', 16); // view | tap | save | share | lead
            $table->string('source', 16)->nullable(); // nfc | qr | link
            $table->string('device', 32)->nullable();
            $table->string('browser', 32)->nullable();
            $table->string('platform', 32)->nullable();
            $table->string('city')->nullable();
            $table->string('country', 2)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['company_id', 'event', 'created_at']);
            $table->index(['user_id', 'event', 'created_at']);
        });
    }

    public function down(): void
    {
        foreach (['card_events', 'leads', 'company_settings', 'business_hours', 'company_media', 'company_services', 'company_locations'] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::table('employees', fn (Blueprint $t) => $t->dropColumn(['slug', 'organization', 'profile_short_description']));
        Schema::table('departments', fn (Blueprint $t) => $t->dropColumn(['description', 'status']));
    }
};
