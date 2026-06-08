<?php

namespace Database\Seeders;

use App\Models\Accessory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AccessorySeeder extends Seeder
{
    public function run(): void
    {
        DB::table('accessories')->insert([
            ['name' => 'Без рамки', 'slug' => 'no-frame', 'type' => 'frame', 'price' => 0, 'is_rare' => false, 'is_featured' => false, 'description' => 'Нет рамки', 'sort_order' => 1],
            ['name' => 'Классическая', 'slug' => 'classic-frame', 'type' => 'frame', 'price' => 100, 'is_rare' => false, 'is_featured' => true, 'description' => 'Классическая рамка', 'sort_order' => 2],
            ['name' => 'Металлик', 'slug' => 'metallic-frame', 'type' => 'frame', 'price' => 300, 'is_rare' => true, 'is_featured' => false, 'description' => 'Блестящая металлическая рамка', 'sort_order' => 3],
            ['name' => 'Неон', 'slug' => 'neon-frame', 'type' => 'frame', 'price' => 500, 'is_rare' => true, 'is_featured' => true, 'description' => 'Яркая неоновая подсветка', 'sort_order' => 4],
            ['name' => 'Без звания', 'slug' => 'no-title', 'type' => 'title', 'price' => 0, 'is_rare' => false, 'is_featured' => false, 'description' => 'Нет звания', 'sort_order' => 1],
            ['name' => 'Новичок', 'slug' => 'novice', 'type' => 'title', 'price' => 0, 'is_rare' => false, 'is_featured' => false, 'description' => 'Простое звание новичка', 'sort_order' => 2],
            ['name' => 'Профессионал', 'slug' => 'professional', 'type' => 'title', 'price' => 200, 'is_rare' => false, 'is_featured' => true, 'description' => 'Звание профессионала', 'sort_order' => 3],
            ['name' => 'Эксперт', 'slug' => 'expert', 'type' => 'title', 'price' => 400, 'is_rare' => true, 'is_featured' => false, 'description' => 'Звание эксперта', 'sort_order' => 4],
            ['name' => 'Мастер', 'slug' => 'master', 'type' => 'title', 'price' => 800, 'is_rare' => true, 'is_featured' => true, 'description' => 'Высшее звание мастера', 'sort_order' => 5],
            ['name' => 'Без оверлея', 'slug' => 'no-overlay', 'type' => 'avatar_overlay', 'price' => 0, 'is_rare' => false, 'is_featured' => false, 'description' => 'Нет оверлея', 'sort_order' => 1],
            ['name' => 'Корона', 'slug' => 'crown', 'type' => 'avatar_overlay', 'price' => 600, 'is_rare' => true, 'is_featured' => true, 'description' => 'Корона поверх аватара', 'sort_order' => 2],
            ['name' => 'Щит', 'slug' => 'shield', 'type' => 'avatar_overlay', 'price' => 400, 'is_rare' => true, 'is_featured' => false, 'description' => 'Щит поверх аватара', 'sort_order' => 3],
            ['name' => 'Сердце', 'slug' => 'heart', 'type' => 'avatar_overlay', 'price' => 200, 'is_rare' => false, 'is_featured' => true, 'description' => 'Сердце поверх аватара', 'sort_order' => 4],
            ['name' => 'Без иконки', 'slug' => 'no-icon', 'type' => 'icon', 'price' => 0, 'is_rare' => false, 'is_featured' => false, 'description' => 'Нет иконки', 'sort_order' => 1],
            ['name' => 'Звезда', 'slug' => 'star', 'type' => 'icon', 'price' => 300, 'is_rare' => false, 'is_featured' => true, 'description' => 'Иконка звезды', 'sort_order' => 2],
            ['name' => 'Луна', 'slug' => 'moon', 'type' => 'icon', 'price' => 500, 'is_rare' => true, 'is_featured' => false, 'description' => 'Иконка луны', 'sort_order' => 3],
            ['name' => 'Солнце', 'slug' => 'sun', 'type' => 'icon', 'price' => 700, 'is_rare' => true, 'is_featured' => true, 'description' => 'Иконка солнца', 'sort_order' => 4],
        ]);
    }
}
