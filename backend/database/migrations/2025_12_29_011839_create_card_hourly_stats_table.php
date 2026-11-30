<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    // database/migrations/xxxx_xx_xx_create_card_hourly_stats_table.php

    public function up()
    {
        Schema::create('card_hourly_stats', function (Blueprint $table) {
            $table->id();
            
            // Relationship with cards table (using UUID if your cards use UUIDs)
            $table->foreignUuid('card_id')->constrained('cards')->onDelete('cascade');
            
            // Time dimensions for aggregation
            $table->date('date');                // e.g., 2023-12-18
            $table->unsignedTinyInteger('hour'); // 0 to 23
            
            // Metrics counters
            $table->unsignedBigInteger('taps')->default(0);        // Profile visits
            $table->unsignedBigInteger('leads')->default(0);       // 'Save Contact' clicks
            
            // JSON column for flexible social media stats
            // Structure: {"facebook": 10, "whatsapp": 5, "website": 2}
            $table->json('social_links_stats')->nullable(); 

            $table->timestamps();

            // Composite unique index to ensure one record per card per hour
            // This is crucial for the upsert logic (update if exists, insert if new)
            $table->unique(['card_id', 'date', 'hour']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('card_hourly_stats');
    }
};
