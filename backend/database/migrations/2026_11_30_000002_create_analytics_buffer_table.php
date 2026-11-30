<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Buffer for analytics events when ANALYTICS_BUFFER=database (hosting without Redis). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analytics_buffer', function (Blueprint $table) {
            $table->id();
            $table->json('payload');
            $table->uuid('batch_id')->nullable()->index();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analytics_buffer');
    }
};
