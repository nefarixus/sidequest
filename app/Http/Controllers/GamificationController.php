<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class GamificationController extends Controller
{
    private const DAILY_ROTATION_COUNT = 5;

    private function ensureSeeded(): void
    {
        $now = now();
        $dailyQuests = [
                [
                    'code' => 'daily_get_1_game',
                    'title' => 'Новая игра дня',
                    'description' => 'Получите 1 игру сегодня',
                    'metric' => 'library_today',
                    'target' => 1,
                    'reward_points' => 80,
                    'is_active' => true,
                    'updated_at' => $now,
                ],
                [
                    'code' => 'daily_get_2_games',
                    'title' => 'Двойной улов',
                    'description' => 'Получите 2 игры сегодня',
                    'metric' => 'library_today',
                    'target' => 2,
                    'reward_points' => 130,
                    'is_active' => true,
                    'updated_at' => $now,
                ],
                [
                    'code' => 'daily_review_1_today',
                    'title' => 'Критик дня',
                    'description' => 'Оставьте 1 отзыв сегодня',
                    'metric' => 'reviews_today',
                    'target' => 1,
                    'reward_points' => 70,
                    'is_active' => true,
                    'updated_at' => $now,
                ],
                [
                    'code' => 'daily_review_2_today',
                    'title' => 'Голос сообщества',
                    'description' => 'Оставьте 2 отзыва сегодня',
                    'metric' => 'reviews_today',
                    'target' => 2,
                    'reward_points' => 120,
                    'is_active' => true,
                    'updated_at' => $now,
                ],
                [
                    'code' => 'daily_favorite_2_today',
                    'title' => 'Охотник за вкусным',
                    'description' => 'Добавьте 2 игры в избранное сегодня',
                    'metric' => 'favorites_today',
                    'target' => 2,
                    'reward_points' => 60,
                    'is_active' => true,
                    'updated_at' => $now,
                ],
                [
                    'code' => 'daily_favorite_4_today',
                    'title' => 'Куратор дня',
                    'description' => 'Добавьте 4 игры в избранное сегодня',
                    'metric' => 'favorites_today',
                    'target' => 4,
                    'reward_points' => 110,
                    'is_active' => true,
                    'updated_at' => $now,
                ],
                [
                    'code' => 'daily_spend_200',
                    'title' => 'Малая экспедиция',
                    'description' => 'Потратьте 200 баллов сегодня',
                    'metric' => 'points_spent_today',
                    'target' => 200,
                    'reward_points' => 90,
                    'is_active' => true,
                    'updated_at' => $now,
                ],
                [
                    'code' => 'daily_spend_500',
                    'title' => 'Большая экспедиция',
                    'description' => 'Потратьте 500 баллов сегодня',
                    'metric' => 'points_spent_today',
                    'target' => 500,
                    'reward_points' => 180,
                    'is_active' => true,
                    'updated_at' => $now,
                ],
                [
                    'code' => 'daily_order_1_today',
                    'title' => 'Активный игрок',
                    'description' => 'Оформите 1 получение игры сегодня',
                    'metric' => 'orders_today',
                    'target' => 1,
                    'reward_points' => 80,
                    'is_active' => true,
                    'updated_at' => $now,
                ],
            ];

        foreach ($dailyQuests as $quest) {
            DB::table('daily_quests')->updateOrInsert(
                ['code' => $quest['code']],
                array_merge(['created_at' => $now], $quest)
            );
        }

        $achievements = [
                [
                    'code' => 'ach_library_5',
                    'title' => 'Начинающий коллекционер',
                    'description' => 'Соберите 5 игр в библиотеке',
                    'metric' => 'library_count',
                    'target' => 5,
                    'reward_points' => 300,
                    'reward_product_id' => null,
                    'is_active' => true,
                    'updated_at' => $now,
                ],
                [
                    'code' => 'ach_reviews_3',
                    'title' => 'Обзорщик',
                    'description' => 'Оставьте 3 отзыва',
                    'metric' => 'reviews_count',
                    'target' => 3,
                    'reward_points' => 250,
                    'reward_product_id' => null,
                    'is_active' => true,
                    'updated_at' => $now,
                ],
                [
                    'code' => 'ach_orders_3',
                    'title' => 'Постоянный игрок',
                    'description' => 'Получите 3 игры',
                    'metric' => 'orders_count',
                    'target' => 3,
                    'reward_points' => 400,
                    'reward_product_id' => null,
                    'is_active' => true,
                    'updated_at' => $now,
                ],
            ];

        foreach ($achievements as $achievement) {
            DB::table('achievements')->updateOrInsert(
                ['code' => $achievement['code']],
                array_merge(['created_at' => $now], $achievement)
            );
        }
    }

    private function selectDailyQuestIds($allQuestIds, string $date): array
    {
        $ids = array_values($allQuestIds);
        if (count($ids) <= self::DAILY_ROTATION_COUNT) {
            return $ids;
        }

        $seed = hash_hmac('sha256', $date, 'daily_quests_salt');
        usort($ids, function ($a, $b) use ($seed) {
            $ha = hexdec(substr(hash_hmac('sha256', $seed . '-' . $a, 'daily_quests_salt'), 0, 8));
            $hb = hexdec(substr(hash_hmac('sha256', $seed . '-' . $b, 'daily_quests_salt'), 0, 8));
            return $ha <=> $hb;
        });

        return array_slice($ids, 0, self::DAILY_ROTATION_COUNT);
    }

    private function userMetrics($user): array
    {
        $cacheKey = "user_metrics_{$user->id}";
        $cached = Cache::get($cacheKey);
        
        if ($cached !== null) {
            return $cached;
        }

        $today = now()->toDateString();
        $userId = $user->id;

        // Оптимизированный запрос - все метрики в одном запросе
        $results = DB::select(
            "SELECT 
                COUNT(*) FILTER (WHERE true) as library_count,
                (SELECT COUNT(*) FROM orders WHERE user_id = ?) as orders_count,
                (SELECT COUNT(*) FROM reviews WHERE user_id = ?) as reviews_count,
                COUNT(*) FILTER (WHERE created_at::date = ?) as library_today,
                (SELECT COUNT(*) FROM orders WHERE user_id = ? AND created_at::date = ?) as orders_today,
                (SELECT COUNT(*) FROM reviews WHERE user_id = ? AND created_at::date = ?) as reviews_today,
                (SELECT COUNT(*) FROM favorites WHERE user_id = ? AND created_at::date = ?) as favorites_today,
                (SELECT COALESCE(SUM(total), 0) FROM orders WHERE user_id = ? AND created_at::date = ?) as points_spent_today
            FROM user_products 
            WHERE user_id = ?",
            [$userId, $userId, $today, $userId, $today, $userId, $today, $userId, $today, $userId, $today, $userId]
        );

        $result = $results[0] ?? (object)[
            'library_count' => 0,
            'orders_count' => 0,
            'reviews_count' => 0,
            'library_today' => 0,
            'orders_today' => 0,
            'reviews_today' => 0,
            'favorites_today' => 0,
            'points_spent_today' => 0
        ];

        $metrics = [
            'library_count' => (int) $result->library_count,
            'orders_count' => (int) $result->orders_count,
            'reviews_count' => (int) $result->reviews_count,
            'library_today' => (int) $result->library_today,
            'orders_today' => (int) $result->orders_today,
            'reviews_today' => (int) $result->reviews_today,
            'favorites_today' => (int) $result->favorites_today,
            'points_spent_today' => (int) $result->points_spent_today,
        ];

        Cache::put($cacheKey, $metrics, now()->addMinutes(5));
        
        return $metrics;
    }

    public function dailyQuests(Request $request)
    {
        $this->ensureSeeded();

        $user = $request->user();
        $cacheKey = "daily_quests_{$user->id}_" . now()->toDateString();
        
        $cached = Cache::get($cacheKey);
        if ($cached !== null) {
            return response()->json($cached);
        }

        $metrics = $this->userMetrics($user);
        $today = now()->toDateString();
        $userId = $user->id;

        // Оптимизированный запрос - все в одном запросе
        $quests = DB::select(
            "WITH selected_quests AS (
                SELECT id, code, title, description, metric, target, reward_points
                FROM daily_quests
                WHERE is_active = true
                ORDER BY id
                LIMIT ?
            ),
            user_quests AS (
                SELECT 
                    sq.*,
                    COALESCE(udq.claimed_at IS NOT NULL, FALSE) as is_claimed,
                    CASE
                        WHEN sq.metric = 'library_today' THEN ?
                        WHEN sq.metric = 'orders_today' THEN ?
                        WHEN sq.metric = 'reviews_today' THEN ?
                        WHEN sq.metric = 'favorites_today' THEN ?
                        WHEN sq.metric = 'points_spent_today' THEN ?
                        ELSE 0
                    END as current_progress
                FROM selected_quests sq
                LEFT JOIN user_daily_quests udq ON udq.daily_quest_id = sq.id 
                    AND udq.user_id = ? 
                    AND udq.quest_date = ?
            )
            SELECT 
                id,
                code,
                title,
                description,
                target,
                LEAST(current_progress, target) as progress,
                reward_points,
                current_progress >= target as is_completed,
                is_claimed,
                (current_progress >= target AND NOT is_claimed) as can_claim
            FROM user_quests
            ORDER BY id",
            [
                self::DAILY_ROTATION_COUNT,
                $metrics['library_today'],
                $metrics['orders_today'],
                $metrics['reviews_today'],
                $metrics['favorites_today'],
                $metrics['points_spent_today'],
                $userId,
                $today
            ]
        );

        Cache::put($cacheKey, $quests, now()->addMinutes(5));
        
        return response()->json($quests);
    }

    public function claimDailyQuest(Request $request, int $id)
    {
        $this->ensureSeeded();

        $user = $request->user();
        $quest = DB::table('daily_quests')->where('id', $id)->where('is_active', true)->first();
        if (!$quest) {
            return response()->json(['message' => 'Задание не найдено.'], 404);
        }

        $today = now()->toDateString();
        $allActiveIds = DB::table('daily_quests')->where('is_active', true)->pluck('id')->all();
        $selectedIds = $this->selectDailyQuestIds($allActiveIds, $today);
        if (!in_array($id, $selectedIds, true)) {
            return response()->json(['message' => 'Это задание недоступно сегодня.'], 400);
        }

        $already = DB::table('user_daily_quests')
            ->where('user_id', $user->id)
            ->where('daily_quest_id', $quest->id)
            ->where('quest_date', $today)
            ->exists();

        if ($already) {
            return response()->json(['message' => 'Награда за это задание уже получена сегодня.'], 400);
        }

        $metrics = $this->userMetrics($user);
        $progress = (int) ($metrics[$quest->metric] ?? 0);
        if ($progress < (int) $quest->target) {
            return response()->json(['message' => 'Задание ещё не выполнено.'], 400);
        }

        DB::transaction(function () use ($user, $quest, $today) {
            DB::table('user_daily_quests')->insert([
                'user_id' => $user->id,
                'daily_quest_id' => $quest->id,
                'quest_date' => $today,
                'claimed_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if ((int) $quest->reward_points > 0) {
                DB::table('users')->where('id', $user->id)->increment('points_balance', (int) $quest->reward_points);
            }
        });

        return response()->json([
            'message' => 'Награда за ежедневное задание получена!',
            'reward_points' => (int) $quest->reward_points,
        ]);
    }

    public function achievements(Request $request)
    {
        $this->ensureSeeded();

        $user = $request->user();
        $cacheKey = "achievements_{$user->id}";
        
        $cached = Cache::get($cacheKey);
        if ($cached !== null) {
            return response()->json($cached);
        }

        $metrics = $this->userMetrics($user);
        $userId = $user->id;

        // Оптимизированный запрос - все в одном запросе
        $achievements = DB::select(
            "WITH user_achievements AS (
                SELECT 
                    a.id,
                    a.code,
                    a.title,
                    a.description,
                    a.metric,
                    a.target,
                    a.reward_points,
                    a.reward_product_id,
                    p.name as reward_product_name,
                    COALESCE(ua.claimed_at IS NOT NULL, FALSE) as is_claimed,
                    CASE
                        WHEN a.metric = 'library_count' THEN ?
                        WHEN a.metric = 'orders_count' THEN ?
                        WHEN a.metric = 'reviews_count' THEN ?
                        ELSE 0
                    END as current_progress
                FROM achievements a
                LEFT JOIN products p ON p.id = a.reward_product_id
                LEFT JOIN user_achievements ua ON ua.achievement_id = a.id AND ua.user_id = ?
                WHERE a.is_active = TRUE
                ORDER BY a.id
            )
            SELECT 
                id,
                code,
                title,
                description,
                target,
                LEAST(current_progress, target) as progress,
                reward_points,
                reward_product_id,
                reward_product_name,
                current_progress >= target as is_completed,
                is_claimed,
                (current_progress >= target AND NOT is_claimed) as can_claim
            FROM user_achievements
            ORDER BY id",
            [
                $metrics['library_count'],
                $metrics['orders_count'],
                $metrics['reviews_count'],
                $userId
            ]
        );

        Cache::put($cacheKey, $achievements, now()->addMinutes(5));
        
        return response()->json($achievements);
    }

    public function claimAchievement(Request $request, int $id)
    {
        $this->ensureSeeded();

        $user = $request->user();
        $achievement = DB::table('achievements')->where('id', $id)->where('is_active', true)->first();
        if (!$achievement) {
            return response()->json(['message' => 'Достижение не найдено.'], 404);
        }

        $already = DB::table('user_achievements')
            ->where('user_id', $user->id)
            ->where('achievement_id', $achievement->id)
            ->exists();

        if ($already) {
            return response()->json(['message' => 'Награда за это достижение уже получена.'], 400);
        }

        $metrics = $this->userMetrics($user);
        $progress = (int) ($metrics[$achievement->metric] ?? 0);
        if ($progress < (int) $achievement->target) {
            return response()->json(['message' => 'Достижение ещё не выполнено.'], 400);
        }

        DB::transaction(function () use ($user, $achievement) {
            DB::table('user_achievements')->insert([
                'user_id' => $user->id,
                'achievement_id' => $achievement->id,
                'claimed_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if ((int) $achievement->reward_points > 0) {
                DB::table('users')->where('id', $user->id)->increment('points_balance', (int) $achievement->reward_points);
            }

            if (!empty($achievement->reward_product_id)) {
                $hasProduct = DB::table('user_products')
                    ->where('user_id', $user->id)
                    ->where('product_id', $achievement->reward_product_id)
                    ->exists();

                if (!$hasProduct) {
                    DB::table('user_products')->insert([
                        'user_id' => $user->id,
                        'product_id' => $achievement->reward_product_id,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        });

        return response()->json([
            'message' => 'Награда за достижение получена!',
            'reward_points' => (int) $achievement->reward_points,
            'reward_product_id' => $achievement->reward_product_id ? (int) $achievement->reward_product_id : null,
        ]);
    }
}
