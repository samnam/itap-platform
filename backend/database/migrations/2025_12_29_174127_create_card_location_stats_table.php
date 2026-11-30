<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::create('card_location_stats', function (Blueprint $table) {
            $table->id();
            
            // الكارت صاحب الإحصائية
            $table->foreignUuid('card_id')->constrained('cards')->onDelete('cascade');
            
            // المكان (الدولة والمدينة)
            $table->string('country')->nullable();
            $table->string('city')->nullable();
            
            // العداد (الرقم اللي هيزيد)
            $table->unsignedBigInteger('visit_count')->default(0);

            $table->timestamps();

            // ⚠️ مهم جداً: عشان ميكررش نفس المدينة لنفس الكارت مرتين
            // إحنا عايزينه يعمل Update للرقم لو المدينة موجودة
            $table->unique(['card_id', 'country', 'city'], 'card_loc_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('card_location_stats');
    }
};
