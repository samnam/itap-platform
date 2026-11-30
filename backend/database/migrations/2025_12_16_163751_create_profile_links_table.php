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
        Schema::create('profile_links', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('card_id')->constrained('cards')->onDelete('cascade');
            $table->foreignId('link_type_id')->constrained('link_types')->onDelete('cascade');
            $table->string('url');
            $table->boolean('is_active');

            $table->string('label')->nullable();
            $table->integer('order')->default(0);
            $table->integer('clicks')->default(0);

            $table->timestamps();
        });
    }


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('profile_links');
    }
};
