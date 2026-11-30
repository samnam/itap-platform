<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Change nfc_inventories foreign keys from CASCADE to SET NULL
     * so NFC inventory records are preserved when a user, company or variant is deleted.
     */
    public function up(): void
    {
        Schema::table('nfc_inventories', function (Blueprint $table) {
            $table->dropForeign('nfc_inventories_ibfk_1');
            $table->dropForeign('nfc_inventories_ibfk_2');
            $table->dropForeign('nfc_inventories_variant_id_foreign');

            $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
            $table->foreign('company_id')->references('id')->on('companies')->onDelete('set null');
            $table->foreign('variant_id')->references('id')->on('varianses')->onDelete('set null');
        });
    }

    /**
     * Reverse the migration.
     */
    public function down(): void
    {
        Schema::table('nfc_inventories', function (Blueprint $table) {
            $table->dropForeign('nfc_inventories_user_id_foreign');
            $table->dropForeign('nfc_inventories_company_id_foreign');
            $table->dropForeign('nfc_inventories_variant_id_foreign');

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
            $table->foreign('variant_id')->references('id')->on('varianses')->onDelete('cascade');
        });
    }
};
