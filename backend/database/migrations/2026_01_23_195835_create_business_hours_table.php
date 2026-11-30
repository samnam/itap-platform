<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_hours', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->onDelete('cascade');
            
            // Day of the week
            $table->enum('day', ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday']);
            
            // Primary business hours
            $table->time('start_time')->nullable(); 
            $table->time('end_time')->nullable();
            
            // Break hours
            $table->time('break_start')->nullable();
            $table->time('break_end')->nullable();
            
            $table->boolean('is_closed')->default(false);
            
            $table->timestamps();

            // Prevent duplicate days for the same company
            $table->unique(['company_id', 'day']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_hours');
    }
};