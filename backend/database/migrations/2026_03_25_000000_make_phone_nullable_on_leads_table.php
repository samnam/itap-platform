<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Uses raw SQL so doctrine/dbal is not required for column changes.
     */
    public function up(): void
    {
        DB::statement('ALTER TABLE leads MODIFY phone VARCHAR(255) NULL');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('leads')->whereNull('phone')->update(['phone' => '']);
        DB::statement('ALTER TABLE leads MODIFY phone VARCHAR(255) NOT NULL');
    }
};
