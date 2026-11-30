<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Guest checkout (POST /api/order without an account) stores orders with no user, but
 * orders.user_id was NOT NULL, so every guest order failed. Make it nullable, and keep
 * order records when an account is deleted (SET NULL instead of CASCADE) for bookkeeping.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE `orders` DROP FOREIGN KEY `orders_user_id_foreign`');
        DB::statement('ALTER TABLE `orders` MODIFY `user_id` BIGINT UNSIGNED NULL');
        DB::statement('ALTER TABLE `orders` ADD CONSTRAINT `orders_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE `orders` DROP FOREIGN KEY `orders_user_id_foreign`');
        DB::statement('ALTER TABLE `orders` MODIFY `user_id` BIGINT UNSIGNED NOT NULL');
        DB::statement('ALTER TABLE `orders` ADD CONSTRAINT `orders_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE');
    }
};
