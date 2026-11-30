<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Update existing NULL types to 'individual' before setting default
        DB::table('users')->whereNull('type')->update(['type' => 'individual']);

        // Alter the type column to include 'review' and set default
        // Note: For enum changes, we need to use raw SQL as Laravel doesn't support altering enum directly
        DB::statement("ALTER TABLE users MODIFY COLUMN type ENUM('individual', 'employee', 'super_admin', 'review') DEFAULT 'individual'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert to original enum without 'review' and without default
        DB::statement("ALTER TABLE users MODIFY COLUMN type ENUM('individual', 'employee', 'super_admin') NULL");
    }
};
