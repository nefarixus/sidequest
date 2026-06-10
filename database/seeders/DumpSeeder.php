<?php

namespace Database\Seeders;

use App\Services\PostgresSequenceService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DumpSeeder extends Seeder
{
    public function run(): void
    {
        DB::getSchemaBuilder()->disableForeignKeyConstraints();

        // Users
        DB::table('users')->insert([
            ['id' => 13, 'login' => 'admin',  'email' => 'admin@admin.com',   'email_verified_at' => null, 'password' => '$2y$10$3RSHKa8WStFKzaTCdo36H.8fhBenhIWNoPVn6TWoefHp5WvmgrWe2', 'role' => 'admin', 'remember_token' => '2bdaviWY7pqC9oAPL8hficX5UIryYt9glwwMI7vktMtqPE7IJjKmmnrw4bSC', 'vk_id' => null, 'created_at' => null, 'updated_at' => null],
            ['id' => 14, 'login' => 'test',   'email' => 'test@test.com',     'email_verified_at' => null, 'password' => '$2y$10$/5sPEUXXpfE/i/N7GOVegecBVDvxnGvtbuFl3KB9jDAf2mc3BoPPm',  'role' => 'user',  'remember_token' => null, 'vk_id' => null, 'created_at' => null, 'updated_at' => null],
            ['id' => 15, 'login' => 'tester', 'email' => 'tester@tester.com', 'email_verified_at' => null, 'password' => '$2y$10$NtEvGtjBIkz2PheYPKMPeuBXaFsKyeG2a.i3IromZ9yNUaiLxbz2K', 'role' => 'user',  'remember_token' => 'qcWfXMJKSnrKtHJPhjer0mf4yuy7n9Q8gsizJlglCd6v13HpnjrH9h5rBe14', 'vk_id' => null, 'created_at' => null, 'updated_at' => null],
        ]);

        // Products
        DB::table('products')->insert([
            ['id' => 1,  'name' => 'Jolly Match-3',            'img' => 'Listing_play_for_free.jpg',                                        'description' => 'Классический match-3 в ярком VR-оформлении.',        'price' => 0.00,   'rating' => 0.00, 'deleted_at' => null, 'created_at' => null, 'updated_at' => null],
            ['id' => 2,  'name' => 'Maestro',                  'img' => 'copy-of-meta_asset_cover_trailer_2560x1440_only.png',               'description' => 'Музыкальное VR-приключение.',                         'price' => 0.00,   'rating' => 0.00, 'deleted_at' => null, 'created_at' => null, 'updated_at' => null],
            ['id' => 3,  'name' => 'BANTER',                   'img' => 'banter_new_listing_v3_copy-1-1.png',                                'description' => 'Общение и миры в виртуальной реальности.',            'price' => 0.00,   'rating' => 0.00, 'deleted_at' => null, 'created_at' => null, 'updated_at' => null],
            ['id' => 4,  'name' => 'Metacity patrol',          'img' => 'app-lab-cover-art-landscape_new.png',                               'description' => 'Киберпанк-песочница: районы Metacity.',               'price' => 349.00, 'rating' => 0.00, 'deleted_at' => null, 'created_at' => null, 'updated_at' => null],
            ['id' => 5,  'name' => 'Cave Crave',               'img' => '38974446_1776802149753873_1245728995774615929_n.jpg',                'description' => 'Исследование пещер и головоломки.',                   'price' => 199.00, 'rating' => 0.00, 'deleted_at' => null, 'created_at' => null, 'updated_at' => null],
            ['id' => 6,  'name' => 'Oktoberfest',              'img' => 'oktoberfest-rides-store-cover-square.png',                          'description' => 'Аттракционы и атмосфера Октоберфеста.',               'price' => 0.00,   'rating' => 0.00, 'deleted_at' => null, 'created_at' => null, 'updated_at' => null],
            ['id' => 7,  'name' => 'My Monsters',              'img' => 'mym_landscape_2560x1440.png',                                       'description' => 'Собери и вырасти своих монстров.',                    'price' => 0.00,   'rating' => 0.00, 'deleted_at' => null, 'created_at' => null, 'updated_at' => null],
            ['id' => 8,  'name' => 'Grit and Valor',           'img' => '499307426_1707159933498868_8457147349349778285_n.jpg',               'description' => 'Экшен и тактика в VR.',                               'price' => 299.00, 'rating' => 0.00, 'deleted_at' => null, 'created_at' => null, 'updated_at' => null],
            ['id' => 9,  'name' => 'Frost Survival ВР',        'img' => '499617803_2485113945220600_1576221352827465812_n.jpg',               'description' => 'Выживание в морозных условиях.',                      'price' => 249.00, 'rating' => 0.00, 'deleted_at' => null, 'created_at' => null, 'updated_at' => null],
            ['id' => 10, 'name' => 'Arcaxer 2',                'img' => 'sidequesta2listingimage.png',                                        'description' => 'Ролевая игра Arcaxer — вторая часть.',                'price' => 449.00, 'rating' => 0.00, 'deleted_at' => null, 'created_at' => null, 'updated_at' => null],
            ['id' => 12, 'name' => "Assassin's Creed Shadows", 'img' => 'EN_EGST_StoreLandscape_2560x1440_2560x1440-35f77ef342bb2d3a3efac25f4fa4d4e0.jfif', 'description' => "Приключение во вселенной Assassin's Creed в VR.", 'price' => 3999.00, 'rating' => 0.00, 'deleted_at' => null, 'created_at' => null, 'updated_at' => null],
            ['id' => 14, 'name' => 'test',                     'img' => '637cbba0ff102a6fef8d354df73273ad_20260505_151751_5894b4.jpg',        'description' => 'test',                                                'price' => 1.00,   'rating' => 0.00, 'deleted_at' => '2026-05-07 00:29:38', 'created_at' => '2026-05-05 12:17:51', 'updated_at' => '2026-05-07 00:29:38'],
        ]);

        // Orders
        DB::table('orders')->insert([
            ['id' => 11, 'user_id' => 14, 'status' => 'paid_test', 'total' => 199.00,  'created_at' => '2026-04-07 16:27:26', 'updated_at' => null],
            ['id' => 12, 'user_id' => 13, 'status' => 'pending',   'total' => 199.00,  'created_at' => '2026-04-17 05:23:03', 'updated_at' => null],
            ['id' => 13, 'user_id' => 13, 'status' => 'paid_test', 'total' => 349.00,  'created_at' => '2026-04-17 05:23:20', 'updated_at' => null],
            ['id' => 14, 'user_id' => 13, 'status' => 'paid_test', 'total' => 3999.00, 'created_at' => '2026-04-17 05:23:57', 'updated_at' => null],
            ['id' => 15, 'user_id' => 15, 'status' => 'paid_test', 'total' => 349.00,  'created_at' => '2026-04-22 11:44:29', 'updated_at' => null],
            ['id' => 16, 'user_id' => 13, 'status' => 'paid_test', 'total' => 1.00,    'created_at' => '2026-05-05 12:18:07', 'updated_at' => '2026-05-05 12:18:07'],
            ['id' => 17, 'user_id' => 15, 'status' => 'paid_test', 'total' => 199.00,  'created_at' => '2026-05-05 12:46:26', 'updated_at' => '2026-05-05 12:46:26'],
        ]);

        // Order items
        DB::table('order_items')->insert([
            ['id' => 11, 'order_id' => 11, 'product_id' => 5,  'price_at_purchase' => 199.00,  'created_at' => null, 'updated_at' => null],
            ['id' => 12, 'order_id' => 12, 'product_id' => 5,  'price_at_purchase' => 199.00,  'created_at' => null, 'updated_at' => null],
            ['id' => 13, 'order_id' => 13, 'product_id' => 4,  'price_at_purchase' => 349.00,  'created_at' => null, 'updated_at' => null],
            ['id' => 14, 'order_id' => 14, 'product_id' => 12, 'price_at_purchase' => 3999.00, 'created_at' => null, 'updated_at' => null],
            ['id' => 15, 'order_id' => 15, 'product_id' => 4,  'price_at_purchase' => 349.00,  'created_at' => null, 'updated_at' => null],
            ['id' => 16, 'order_id' => 16, 'product_id' => 14, 'price_at_purchase' => 1.00,    'created_at' => '2026-05-05 12:18:07', 'updated_at' => '2026-05-05 12:18:07'],
            ['id' => 17, 'order_id' => 17, 'product_id' => 5,  'price_at_purchase' => 199.00,  'created_at' => '2026-05-05 12:46:26', 'updated_at' => '2026-05-05 12:46:26'],
        ]);

        // User products (library)
        DB::table('user_products')->insert([
            ['user_id' => 13, 'product_id' => 2,  'created_at' => '2026-04-17 05:23:12', 'updated_at' => null],
            ['user_id' => 13, 'product_id' => 4,  'created_at' => '2026-04-17 05:23:21', 'updated_at' => null],
            ['user_id' => 13, 'product_id' => 12, 'created_at' => '2026-04-17 05:23:57', 'updated_at' => null],
            ['user_id' => 13, 'product_id' => 14, 'created_at' => '2026-05-05 12:18:07', 'updated_at' => '2026-05-05 12:18:07'],
            ['user_id' => 14, 'product_id' => 3,  'created_at' => '2026-04-07 16:27:18', 'updated_at' => null],
            ['user_id' => 14, 'product_id' => 5,  'created_at' => '2026-04-07 16:27:27', 'updated_at' => null],
            ['user_id' => 15, 'product_id' => 3,  'created_at' => '2026-04-22 11:44:27', 'updated_at' => null],
            ['user_id' => 15, 'product_id' => 4,  'created_at' => '2026-04-22 11:44:30', 'updated_at' => null],
            ['user_id' => 15, 'product_id' => 5,  'created_at' => '2026-05-05 12:46:26', 'updated_at' => '2026-05-05 12:46:26'],
        ]);

        DB::getSchemaBuilder()->enableForeignKeyConstraints();

        PostgresSequenceService::fixAll();
    }
}
