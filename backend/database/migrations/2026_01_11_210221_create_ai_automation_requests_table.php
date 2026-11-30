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
        Schema::create('ai_automation_requests', function (Blueprint $table) {
            $table->id();
            $table->uuid('card_id');
            $table->string('type')->index(); // 'extraction', 'animation', etc.
            $table->string('status')->index(); // 'pending', 'processing', 'completed', 'failed'
            $table->json('payload')->nullable(); // Original data or metadata
            $table->json('response')->nullable(); // Store the extracted data or result URL
            $table->text('error')->nullable();
            $table->timestamps();

            // Foreign key to cards table
            $table->foreign('card_id')->references('id')->on('cards')->onDelete('cascade');
            
            // Compound index for fast lookup of a specific type for a card
            $table->index(['card_id', 'type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_automation_requests');
    }
};
