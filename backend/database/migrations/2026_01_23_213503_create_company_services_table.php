<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->onDelete('cascade');
            
            $table->string('name'); // Service/Product name
            $table->string('category')->nullable();
            $table->text('description')->nullable();
            $table->string('image')->nullable(); // Cover image
            $table->decimal('price', 10, 2)->nullable(); // Price (optional)
            $table->string('call_to_action_url')->nullable(); // External link (e.g., WhatsApp, Web)
            
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0); // Sorting order
            
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_services');
    }
};