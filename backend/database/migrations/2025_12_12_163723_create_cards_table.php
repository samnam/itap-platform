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
        Schema::create('cards', function (Blueprint $table) {
            $table->uuid('id')->primary(); 

            // 1. Ownership & Origin
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('cascade');
            
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            
            $table->foreignId('company_id')->nullable()->constrained('companies')->onDelete('set null');

            // 2. Card Details
            $table->integer('card_number')->nullable();
            $table->string('full_name');
            $table->string('email')->nullable();
            $table->string('phone_num')->nullable();
            $table->string('profile_image')->nullable();
            
            $table->enum('type', ['PERSONAL', 'EMPLOYEE', 'COMPANY'])->default('PERSONAL');
            $table->enum('status', ['ACTIVE', 'FROZEN', 'SUSPENDED', 'BLOCKED'])->default('ACTIVE');
            
            $table->boolean('is_primary')->default(false);
            $table->integer('contacts_count')->default(0);

            // 3. Profile Customization
            $table->text('bio')->nullable();
            $table->string('company_name')->nullable();
            $table->string('position')->nullable();
            $table->enum('theme_id', ['MODERN', 'CLASSIC'])->default('MODERN');
            $table->enum('color_scheme', ['LIGHT', 'DARK'])->default('LIGHT');
            $table->string('cover_image')->nullable(); 
            $table->text('video_url')->nullable(); 

            // 4. Settings
            $table->json('settings')->nullable();     

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cards');
    }
};
