<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->onDelete('cascade')->unique();

            // 1. Statistics
            // Stores JSON array: [{"label": "Years", "value": "10"}, ...]
            $table->json('statistics')->nullable(); 

            // 2. Integration Settings
            $table->boolean('google_business_enabled')->default(false);
            $table->string('google_business_api_key')->nullable();
            $table->boolean('linkedin_enabled')->default(false);
            $table->string('webhook_url')->nullable();

            // 3. SEO & Metadata
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->string('keywords')->nullable(); 


            // Branding 
            $table->string('template')->default('classic'); 
            
            $table->string('primary_color')->default('#000000');
            $table->string('secondary_color')->default('#000000');
            
            $table->string('font')->default('Inter');
            
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_settings');
    }
};