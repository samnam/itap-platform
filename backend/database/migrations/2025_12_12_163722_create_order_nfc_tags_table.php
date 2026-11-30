<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_nfc_tags', function (Blueprint $table) {
            $table->id();
            
            // Order ID foreign key
            $table->foreignId('order_id')->constrained('orders')->onDelete('cascade');
            
            // NFC Inventory UUID foreign key
            $table->uuid('nfc_inventory_id');
            $table->foreign('nfc_inventory_id')->references('id')->on('nfc_inventories')->onDelete('cascade');

            // Prevent duplicate tags in the same order
            $table->unique(['order_id', 'nfc_inventory_id']); 

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_nfc_tags');
    }
};