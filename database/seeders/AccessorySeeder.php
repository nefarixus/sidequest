<?php

namespace Database\Seeders;

use App\Models\Accessory;
use Illuminate\Database\Seeder;

class AccessorySeeder extends Seeder
{
    public function run(): void
    {
        $accessories = [
            ['name' => 'Стандарт', 'slug' => 'standard-frame', 'type' => 'frame', 'price' => 0, 'is_rare' => false, 'is_featured' => false, 'description' => 'Обычная серая рамка', 'sort_order' => 1],
            ['name' => 'Новичок', 'slug' => 'novice-frame', 'type' => 'frame', 'price' => 100, 'is_rare' => false, 'is_featured' => false, 'description' => 'Серая рамка для начинающих', 'sort_order' => 2],
            ['name' => 'Зелёный луч', 'slug' => 'green-beam-frame', 'type' => 'frame', 'price' => 250, 'is_rare' => false, 'is_featured' => false, 'description' => 'Зелёная светящаяся рамка', 'sort_order' => 3],
            ['name' => 'Неоновый', 'slug' => 'neon-frame', 'type' => 'frame', 'price' => 500, 'is_rare' => true, 'is_featured' => true, 'description' => 'Яркая неоновая рамка', 'sort_order' => 4],
            ['name' => 'Золотой', 'slug' => 'gold-frame', 'type' => 'frame', 'price' => 1000, 'is_rare' => true, 'is_featured' => true, 'description' => 'Премиальная золотая рамка', 'sort_order' => 5],
            ['name' => 'Радужный', 'slug' => 'rainbow-frame', 'type' => 'frame', 'price' => 2000, 'is_rare' => true, 'is_featured' => true, 'description' => 'Анимированная радужная рамка', 'sort_order' => 6],

            ['name' => 'Гость', 'slug' => 'guest-title', 'type' => 'title', 'price' => 0, 'is_rare' => false, 'is_featured' => false, 'description' => 'Базовое звание', 'sort_order' => 1],
            ['name' => 'Исследователь', 'slug' => 'explorer-title', 'type' => 'title', 'price' => 150, 'is_rare' => false, 'is_featured' => false, 'description' => 'Для активных пользователей', 'sort_order' => 2],
            ['name' => 'Коллекционер', 'slug' => 'collector-title', 'type' => 'title', 'price' => 400, 'is_rare' => false, 'is_featured' => true, 'description' => 'Для собирателей игр', 'sort_order' => 3],
            ['name' => 'Селебрити', 'slug' => 'celebrity-title', 'type' => 'title', 'price' => 800, 'is_rare' => true, 'is_featured' => true, 'description' => 'Звёздное звание', 'sort_order' => 4],
            ['name' => 'Легенда', 'slug' => 'legend-title', 'type' => 'title', 'price' => 2500, 'is_rare' => true, 'is_featured' => true, 'description' => 'Высшее звание', 'sort_order' => 5],

            ['name' => 'Без оверлея', 'slug' => 'no-overlay', 'type' => 'avatar_overlay', 'price' => 0, 'is_rare' => false, 'is_featured' => false, 'description' => 'Нет оверлея', 'sort_order' => 1],
            ['name' => 'Огонь', 'slug' => 'fire-overlay', 'type' => 'avatar_overlay', 'price' => 600, 'is_rare' => true, 'is_featured' => true, 'description' => 'Пламенный оверлей', 'sort_order' => 2],
            ['name' => 'Лёд', 'slug' => 'ice-overlay', 'type' => 'avatar_overlay', 'price' => 600, 'is_rare' => true, 'is_featured' => false, 'description' => 'Ледяной оверлей', 'sort_order' => 3],
            ['name' => 'Корона', 'slug' => 'crown-overlay', 'type' => 'avatar_overlay', 'price' => 1500, 'is_rare' => true, 'is_featured' => true, 'description' => 'Золотая корона', 'sort_order' => 4],

            ['name' => 'Без иконки', 'slug' => 'no-icon', 'type' => 'icon', 'price' => 0, 'is_rare' => false, 'is_featured' => false, 'description' => 'Нет иконки', 'sort_order' => 1],
            ['name' => 'Огонь', 'slug' => 'fire-icon', 'type' => 'icon', 'price' => 200, 'is_rare' => false, 'is_featured' => false, 'description' => 'Иконка огня', 'sort_order' => 2],
            ['name' => 'Сердце', 'slug' => 'heart-icon', 'type' => 'icon', 'price' => 200, 'is_rare' => false, 'is_featured' => false, 'description' => 'Иконка сердца', 'sort_order' => 3],
            ['name' => 'Звезда', 'slug' => 'star-icon', 'type' => 'icon', 'price' => 500, 'is_rare' => true, 'is_featured' => true, 'description' => 'Золотая звезда', 'sort_order' => 4],
            ['name' => 'Алмаз', 'slug' => 'diamond-icon', 'type' => 'icon', 'price' => 1000, 'is_rare' => true, 'is_featured' => true, 'description' => 'Бриллиантовая иконка', 'sort_order' => 5],

            ['name' => 'Без эффекта', 'slug' => 'no-effect', 'type' => 'effect', 'price' => 0, 'is_rare' => false, 'is_featured' => false, 'description' => 'Нет эффекта', 'sort_order' => 1],
            ['name' => 'Частицы', 'slug' => 'particles-effect', 'type' => 'effect', 'price' => 700, 'is_rare' => true, 'is_featured' => true, 'description' => 'Анимированные частицы', 'sort_order' => 2],
            ['name' => 'Свечение', 'slug' => 'glow-effect', 'type' => 'effect', 'price' => 800, 'is_rare' => true, 'is_featured' => false, 'description' => 'Мягкое свечение', 'sort_order' => 3],
            ['name' => 'Спектр', 'slug' => 'spectrum-effect', 'type' => 'effect', 'price' => 1500, 'is_rare' => true, 'is_featured' => true, 'description' => 'Радужный спектр', 'sort_order' => 4],
        ];

        foreach ($accessories as $acc) {
            Accessory::firstOrCreate(
                ['slug' => $acc['slug']],
                $acc
            );
        }
    }
}
