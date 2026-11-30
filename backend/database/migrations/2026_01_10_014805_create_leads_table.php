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
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            // Link lead to a specific card
            $table->foreignUuid('card_id')->nullable()->constrained('cards')->onDelete('cascade');
            
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone'); 
            $table->string('company')->nullable();
            $table->text('notes')->nullable();
            $table->string('connected_with')->nullable(); 
            $table->string('connected_email')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};
