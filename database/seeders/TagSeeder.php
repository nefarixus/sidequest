<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Tag;

class TagSeeder extends Seeder
{
    public function run(): void
    {
        $tags = [
            ['name' => 'Новинка', 'slug' => 'new', 'color' => '#dc2626'],
            ['name' => 'Популярное', 'slug' => 'popular', 'color' => '#f59e0b'],
            ['name' => 'Скидка', 'slug' => 'sale', 'color' => '#10b981'],
            ['name' => 'Эксклюзив', 'slug' => 'exclusive', 'color' => '#8b5cf6'],
            ['name' => 'Многопользовательский', 'slug' => 'multiplayer', 'color' => '#3b82f6'],
            ['name' => 'Хоррор', 'slug' => 'horror', 'color' => '#7c2d12'],
            ['name' => 'Приключение', 'slug' => 'adventure', 'color' => '#06b6d4'],
            ['name' => 'Спорт', 'slug' => 'sports', 'color' => '#ef4444'],
        ];

        foreach ($tags as $tag) {
            Tag::firstOrCreate($tag);
        }
    }
}