<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            // Field names match the legacy iTap API (camelCase names kept on purpose).
            $table->string('type', 32)->default('individual')->index(); // super_admin | individual | company | employee
            $table->string('account_type', 32)->default('individual');
            $table->string('fName')->nullable();
            $table->string('mName')->nullable();
            $table->string('lName')->nullable();
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password')->nullable(); // null for social-login accounts
            $table->string('phone_num', 32)->nullable();
            $table->string('sex', 16)->nullable();
            $table->string('age', 8)->nullable();
            $table->string('profile_url_slug')->nullable()->unique();
            $table->text('profile_image')->nullable();
            $table->text('profile_video')->nullable();
            $table->text('profile_animation')->nullable();
            $table->text('bio')->nullable();
            $table->string('profile_language', 8)->nullable();
            $table->text('email_signature')->nullable();
            $table->string('company_name')->nullable();
            $table->string('position')->nullable();
            $table->text('fcm_token')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
