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
        Schema::table('ai_automation_requests', function (Blueprint $table) {
            $table->unsignedInteger('tokens_used')->nullable()->after('error');
            $table->decimal('cost', 10, 6)->nullable()->after('tokens_used');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ai_automation_requests', function (Blueprint $table) {
            $table->dropColumn(['tokens_used', 'cost']);
        });
    }
};
