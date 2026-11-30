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
        Schema::table('cards', function (Blueprint $table) {
            $table->boolean('is_used_ai_extracted')->default(false)->after('video_url');
            $table->boolean('is_used_ai_animated_image')->default(false)->after('is_used_ai_extracted');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cards', function (Blueprint $table) {
            $table->dropColumn([
                'is_used_ai_extracted',
                'is_used_ai_animated_image',
            ]);
        });
    }
};
