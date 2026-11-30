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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade')->nullable();
            $table->foreignId('varianse_id')->constrained('varianses')->onDelete('cascade'); 
            $table->string('email');
            $table->string('phone_num');

            $table->integer('qty');
            $table->decimal('total_cost', 10, 2);
            
            $table->string('address')->nullable();
            
            // Status Flags
            $table->boolean('out_for_delivery')->default(0);
            $table->boolean('delivered')->default(0);
            $table->string('status')->default('PENDING'); // PENDING, PROCESSING, SHIPPED, DELIVERED
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
