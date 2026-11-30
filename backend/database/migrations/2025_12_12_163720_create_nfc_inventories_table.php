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
        Schema::create('nfc_inventories', function (Blueprint $table) {
            $table->uuid('id')->primary(); 
            $table->foreignId('variant_id')->nullable()->constrained('varianses')->onDelete('cascade');
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('cascade');
            $table->foreignId('company_id')->nullabel()->constrained('companies')->onDelete('cascade');
            $table->boolean('assigned')->default(false);
            $table->enum('status', ['IN_STOCK', 'CLAIMED', 'LOST', 'BLACKLISTED', 'SUSPENDED'])->default('IN_STOCK');
            $table->string('batch');
            $table->timestamps();
        });
    }
    
    /**
    * Reverse the migrations.
    */
    public function down(): void
    {
        Schema::dropIfExists('nfc_inventories');
    }
};
