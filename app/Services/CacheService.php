<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

class CacheService
{
    /**
     * Ключи для кэша
     */
    public const CACHE_CATEGORIES = 'cache_categories';
    public const CACHE_TAGS = 'cache_tags';
    public const CACHE_METRICS = 'cache_metrics';
    public const CACHE_GAMIFICATION_METRICS = 'cache_gamification_metrics';

    /**
     * Время жизни кэша в секундах (5 минут)
     */
    public const CACHE_TTL = 300;

    /**
     * Получить или создать кэшированные категории
     */
    public static function getCategories(): array
    {
        return Cache::remember(self::CACHE_CATEGORIES, self::CACHE_TTL, function () {
            return \App\Models\Category::whereBool('is_active', true)
                ->select('id', 'name', 'slug', 'description')
                ->withCount('products')
                ->orderBy('name')
                ->get()
                ->map(fn($c) => [
                    'id' => $c->id,
                    'name' => $c->name,
                    'slug' => $c->slug,
                    'description' => $c->description,
                    'products_count' => $c->products_count,
                ])
                ->toArray();
        });
    }

    /**
     * Получить или создать кэшированные теги
     */
    public static function getTags(): array
    {
        return Cache::remember(self::CACHE_TAGS, self::CACHE_TTL, function () {
            return \App\Models\Tag::whereBool('is_active', true)
                ->select('id', 'name', 'slug', 'color')
                ->withCount('products')
                ->orderBy('name')
                ->get()
                ->map(fn($t) => [
                    'id' => $t->id,
                    'name' => $t->name,
                    'slug' => $t->slug,
                    'color' => $t->color,
                    'products_count' => $t->products_count,
                ])
                ->toArray();
        });
    }

    /**
     * Получить или создать кэшированные метрики
     */
    public static function getMetrics(): array
    {
        return Cache::remember(self::CACHE_METRICS, self::CACHE_TTL, function () {
            return \App\Models\DailyQuest::select('metric')
                ->distinct()
                ->pluck('metric')
                ->toArray();
        });
    }

    /**
     * Получить метрики с названиями
     */
    public static function getGamificationMetricsWithLabels(): array
    {
        return Cache::remember(self::CACHE_GAMIFICATION_METRICS, self::CACHE_TTL, function () {
            $metrics = [
                'library_count' => ['label' => 'Всего игр в библиотеке', 'value' => 'library_count'],
                'library_today' => ['label' => 'Добавлено игр сегодня', 'value' => 'library_today'],
                'reviews_count' => ['label' => 'Всего отзывов', 'value' => 'reviews_count'],
                'reviews_today' => ['label' => 'Отзывов сегодня', 'value' => 'reviews_today'],
                'quests_completed' => ['label' => 'Выполненных заданий', 'value' => 'quests_completed'],
                'achievements_unlocked' => ['label' => 'Разблокированных достижений', 'value' => 'achievements_unlocked'],
            ];

            $result = [];
            foreach ($metrics as $code => $data) {
                $result[] = $data;
            }

            return $result;
        });
    }

    /**
     * Очистить кэш категорий и тегов
     */
    public static function invalidateCatalogCache(): void
    {
        Cache::forget(self::CACHE_CATEGORIES);
        Cache::forget(self::CACHE_TAGS);
    }

    /**
     * Очистить кэш метрик
     */
    public static function invalidateGamificationCache(): void
    {
        Cache::forget(self::CACHE_METRICS);
        Cache::forget(self::CACHE_GAMIFICATION_METRICS);
    }

    /**
     * Очистить весь кэш
     */
    public static function invalidateAll(): void
    {
        Cache::forget(self::CACHE_CATEGORIES);
        Cache::forget(self::CACHE_TAGS);
        Cache::forget(self::CACHE_METRICS);
        Cache::forget(self::CACHE_GAMIFICATION_METRICS);
    }
}
