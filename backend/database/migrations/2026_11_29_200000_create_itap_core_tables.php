<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Core iTap tables. Column names mirror the legacy API responses so data can be
 * migrated 1:1 and responses stay compatible with existing mobile app versions.
 * Legacy spellings (e.g. "varianse_id", "variances") are kept deliberately.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_metadata', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('device_name')->nullable();
            $table->string('app_version', 32)->nullable();
            $table->timestamps();
        });

        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->string('email')->nullable()->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('industry')->nullable();
            $table->string('phone_num', 32)->nullable();
            $table->text('address')->nullable();
            $table->text('description')->nullable();
            $table->string('website')->nullable();
            $table->string('employees_size', 32)->nullable();
            $table->string('main_reason')->nullable();
            $table->timestamp('booked_date')->nullable();
            $table->text('logo')->nullable();
            $table->string('slug')->unique();
            $table->timestamps();
        });

        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $table->string('position')->nullable();
            $table->string('role', 32)->default('employee'); // admin | employee | manager | subscriber
            $table->string('status', 16)->default('active'); // active | pending | inactive
            $table->timestamps();
            $table->unique(['user_id', 'company_id']);
        });

        Schema::create('cards', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('company_id')->nullable()->constrained()->nullOnDelete();
            $table->string('card_number', 32)->nullable()->unique();
            $table->string('slug')->nullable()->index();
            $table->boolean('is_primary')->default(false);
            $table->string('status', 16)->default('ACTIVE')->index(); // ACTIVE | FROZEN | SUSPENDED | BLOCKED
            $table->string('theme', 16)->default('MODERN'); // MODERN | CLASSIC
            $table->string('mode', 8)->default('LIGHT'); // LIGHT | DARK
            $table->json('profile')->nullable(); // card-specific profile overrides
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('subtitle')->nullable();
            $table->longText('description')->nullable(); // markdown
            $table->text('compatibility')->nullable();
            $table->timestamps();
        });

        // Legacy name: product "variances" (= variants).
        Schema::create('product_variances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->integer('price');
            $table->json('images')->nullable();
            $table->string('colors')->nullable();
            $table->integer('qty')->default(0);
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('varianse_id')->nullable()->constrained('product_variances')->nullOnDelete();
            $table->string('email')->nullable();
            $table->string('phone_num', 32)->nullable();
            $table->unsignedInteger('qty')->default(1);
            $table->decimal('total_cost', 10, 2)->default(0);
            $table->text('address')->nullable();
            $table->boolean('out_for_delivery')->default(false);
            $table->boolean('delivered')->default(false);
            $table->string('status', 16)->default('pending')->index(); // pending | processing | shipped | completed | cancelled
            $table->timestamps();
        });

        Schema::create('nfc_tags', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('variant_id')->nullable()->constrained('product_variances')->nullOnDelete();
            $table->boolean('assigned')->default(false);
            $table->string('status', 16)->default('IN_STOCK')->index(); // IN_STOCK | CLAIMED | BLACKLISTED
            $table->string('batch')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('company_id')->nullable()->constrained()->nullOnDelete();
            $table->string('claimed_slug')->nullable();
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->json('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['notifications', 'nfc_tags', 'orders', 'product_variances', 'products', 'cards', 'employees', 'departments', 'companies', 'user_metadata'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
