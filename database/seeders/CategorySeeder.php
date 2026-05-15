<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $categories = [
            ['name' => 'Экшен',   'slug' => 'action',       'description' => 'Динамичные VR-игры, требующие быстрой реакции.',           'sort_order' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Приключения', 'slug' => 'adventure',  'description' => 'Сюжетные VR-приключения с исследованием миров.',           'sort_order' => 2, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Симуляторы', 'slug' => 'simulation',  'description' => 'Реалистичные симуляторы в виртуальной реальности.',        'sort_order' => 3, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Стратегии',  'slug' => 'strategy',    'description' => 'Стратегические игры с управлением в VR.',                  'sort_order' => 4, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Головоломки', 'slug' => 'puzzle',     'description' => 'Логические игры и головоломки для VR.',                    'sort_order' => 5, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Спорт',     'slug' => 'sports',       'description' => 'Спортивные симуляторы и фитнес-приложения в VR.',           'sort_order' => 6, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Хоррор',    'slug' => 'horror',       'description' => 'Страшные VR-игры с атмосферой ужаса.',                     'sort_order' => 7, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Многопользовательские', 'slug' => 'multiplayer', 'description' => 'Игры с поддержкой мультиплеера в VR.',             'sort_order' => 8, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Образование', 'slug' => 'education',   'description' => 'Обучающие и познавательные VR-приложения.',               'sort_order' => 9, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Музыка',    'slug' => 'music',        'description' => 'Музыкальные игры и ритм-игры в виртуальной реальности.',    'sort_order' => 10, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Инди / Экспериментальные', 'slug' => 'indie', 'description' => 'Независимые и экспериментальные VR-проекты.', 'sort_order' => 11, 'created_at' => $now, 'updated_at' => $now],
        ];

        DB::table('categories')->insert($categories);

        // Связи: продукт - категория (привязываем продукты к категориям)
        $productCategories = [
            // Action
            [2 => 1], [3 => 1], [4 => 1], [8 => 1], [12 => 1],
            // Adventure
            [2 => 2], [4 => 2], [6 => 2], [12 => 2],
            // Simulation
            [1 => 3], [5 => 3], [6 => 3], [9 => 3],
            // Strategy
            [4 => 4], [8 => 4],
            // Puzzle
            [1 => 5], [5 => 5],
            // Sports
            [6 => 6],
            // Horror
            [9 => 7],
            // Multiplayer
            [3 => 8], [7 => 8],
            // Education
            [1 => 9],
            // Music
            [2 => 10],
        ];

        $pivotData = [];
        foreach ($productCategories as $mapping) {
            $productId = array_key_first($mapping);
            $catSlugs  = [$mapping[$productId]];
            $category = DB::table('categories')->where('id', $mapping[$productId])->first();
            if ($category) {
                $pivotData[] = ['product_id' => $productId, 'category_id' => $category->id];
            }
        }

        if (!empty($pivotData)) {
            DB::table('category_product')->insert($pivotData);
        }
    }
}