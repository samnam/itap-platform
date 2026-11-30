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
    Schema::create('visits', function (Blueprint $table) {
        $table->id();
        
        $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('cascade');
        $table->foreignId('company_id')->nullable()->constrained('companies');
        
        $table->foreignUuid('card_id')->nullable()->constrained('cards')->nullOnDelete();        
        $table->string('ip_address')->nullable();
        $table->string('device_type')->nullable(); // mobile, desktop, tablet
        $table->string('platform')->nullable();    // iOS, Android, Windows
        $table->string('browser')->nullable();     // Chrome, Safari
        $table->string('city')->nullable();     
        $table->string('country')->nullable();
        $table->string('type')->default('tap');    // tap, lead, social
        $table->json('meta')->nullable();          // Stores extra info (e.g. facebook link)
        $table->timestamps(); 
    });
}
    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('visits');
    }
};
