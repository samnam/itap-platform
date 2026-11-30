<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Change order_nfc_tags foreign keys from CASCADE to SET NULL.
     * Both columns are made nullable first, since SET NULL requires it.
     */
    public function up(): void
    {
        Schema::table('order_nfc_tags', function (Blueprint $table) {
            // Make columns nullable so SET NULL can work
            $table->unsignedBigInteger('order_id')->nullable()->change();
            $table->uuid('nfc_inventory_id')->nullable()->change();

            // Drop existing CASCADE FKs
            $table->dropForeign('order_nfc_tags_order_id_foreign');
            $table->dropForeign('order_nfc_tags_nfc_inventory_id_foreign');

            // Re-add FKs with SET NULL
            $table->foreign('order_id')->references('id')->on('orders')->onDelete('set null');
            $table->foreign('nfc_inventory_id')->references('id')->on('nfc_inventories')->onDelete('set null');
        });
    }

    /**
     * Reverse the migration.
     */
    public function down(): void
    {
        Schema::table('order_nfc_tags', function (Blueprint $table) {
            $table->dropForeign('order_nfc_tags_order_id_foreign');
            $table->dropForeign('order_nfc_tags_nfc_inventory_id_foreign');

            $table->foreign('order_id')->references('id')->on('orders')->onDelete('cascade');
            $table->foreign('nfc_inventory_id')->references('id')->on('nfc_inventories')->onDelete('cascade');

            $table->unsignedBigInteger('order_id')->nullable(false)->change();
            $table->uuid('nfc_inventory_id')->nullable(false)->change();
        });
    }
};
