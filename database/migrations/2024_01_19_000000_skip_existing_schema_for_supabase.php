<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Supabase уже содержит схему — помечаем create-миграции выполненными без повторного CREATE.
 */
return new class extends Migration
{
    private array $markAsRan = [
        '2024_01_01_000000_add_gamification_indexes',
        '2024_01_01_000001_create_filters_and_application_filters_tables',
        '2024_01_01_000002_create_product_screenshots_table',
        '2024_05_04_123456_create_users_table',
        '2024_05_04_123457_create_products_table',
        '2024_05_04_123458_create_user_products_table',
        '2024_05_04_123460_create_orders_table',
        '2024_05_04_123461_create_order_items_table',
        '2024_05_20_000001_create_accessories_tables',
        '2026_05_07_034230_create_reviews_table',
        '2026_05_07_034231_create_favorites_table',
        '2026_05_07_034231_add_vk_id_to_users_table',
        '2026_05_11_000001_create_categories_table',
        '2026_05_11_000002_add_profile_fields_to_users',
        '2026_05_11_000003_create_news_table',
        '2026_05_11_000004_create_notifications_table',
        '2026_05_12_000005_add_points_balance_to_users_table',
        '2026_05_12_000006_create_gamification_tables',
        '2026_05_15_000007_create_tags_table',
        '2026_05_15_000010_create_image_blobs_table',
        '2026_05_15_000011_add_download_file_to_products_table',
        '2026_05_15_120000_create_personal_access_tokens_table',
        'create_sessions_table',
    ];

    public function up(): void
    {
        $batch = (int) DB::table('migrations')->max('batch');

        foreach ($this->markAsRan as $migration) {
            if (DB::table('migrations')->where('migration', $migration)->exists()) {
                continue;
            }

            $batch++;
            DB::table('migrations')->insert([
                'migration' => $migration,
                'batch' => $batch,
            ]);
        }
    }

    public function down(): void
    {
        DB::table('migrations')->whereIn('migration', $this->markAsRan)->delete();
    }
};
