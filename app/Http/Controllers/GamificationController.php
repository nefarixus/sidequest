<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GamificationController extends Controller
{
    private const DAILY_ROTATION_COUNT = 5;

    /**
     * Синхронизирует все задания и достижения с БД.
     * updateOrInsert() при совпадении обновляет только переданные поля, не затрагивая created_at.
     */
    private function ensureSeeded(): void
    {
        static $seeded = false;
        if ($seeded) return;

        $now = now();
        $dailyQuests = [
            ['code' => 'daily_get_1_game', 'title' => 'Новая игра дня', 'description' => 'Получите 1 игру сегодня', 'metric' => 'library_today', 'target' => 1, 'reward_points' => 80],
            ['code' => 'daily_get_2_games', 'title' => 'Двойной улов', 'description' => 'Получите 2 игры сегодня', 'metric' => 'library_today', 'target' => 2, 'reward_points' => 130],
            ['code' => 'daily_review_1_today', 'title' => 'Критик дня', 'description' => 'Оставьте 1 отзыв сегодня', 'metric' => 'reviews_today', 'target' => 1, 'reward_points' => 70],
            ['code' => 'daily_review_2_today', 'title' => 'Голос сообщества', 'description' => 'Оставьте 2 отзыва сегодня', 'metric' => 'reviews_today', 'target' => 2, 'reward_points' => 120],
            ['code' => 'daily_favorite_2_today', 'title' => 'Охотник за вкусным', 'description' => 'Добавьте 2 игры в избранное сегодня', 'metric' => 'favorites_today', 'target' => 2, 'reward_points' => 60],
            ['code' => 'daily_favorite_4_today', 'title' => 'Куратор дня', 'description' => 'Добавьте 4 игры в избранное сегодня', 'metric' => 'favorites_today', 'target' => 4, 'reward_points' => 110],
            ['code' => 'daily_spend_200', 'title' => 'Малая экспедиция', 'description' => 'Потратьте 200 баллов сегодня', 'metric' => 'points_spent_today', 'target' => 200, 'reward_points' => 90],
            ['code' => 'daily_spend_500', 'title' => 'Большая экспедиция', 'description' => 'Потратьте 500 баллов сегодня', 'metric' => 'points_spent_today', 'target' => 500, 'reward_points' => 180],
            ['code' => 'daily_order_1_today', 'title' => 'Активный игрок', 'description' => 'Оформите 1 получение игры сегодня', 'metric' => 'orders_today', 'target' => 1, 'reward_points' => 80],
        ];

        foreach ($dailyQuests as $quest) {
            DB::table('daily_quests')->updateOrInsert(
                ['code' => $quest['code']],
                [
                    'is_active' => true,
                    'title' => $quest['title'],
                    'description' => $quest['description'],
                    'metric' => $quest['metric'],
                    'target' => $quest['target'],
                    'reward_points' => $quest['reward_points'],
                    'updated_at' => $now,
                ]
            );
        }

        $achievements = [
            ['code' => 'ach_library_5', 'title' => 'Начинающий коллекционер', 'description' => 'Соберите 5 игр в библиотеке', 'metric' => 'library_count', 'target' => 5, 'reward_points' => 300, 'reward_product_id' => null],
            ['code' => 'ach_reviews_3', 'title' => 'Обзорщик', 'description' => 'Оставьте 3 отзыва', 'metric' => 'reviews_count', 'target' => 3, 'reward_points' => 250, 'reward_product_id' => null],
            ['code' => 'ach_orders_3', 'title' => 'Постоянный игрок', 'description' => 'Получите 3 игры', 'metric' => 'orders_count', 'target' => 3, 'reward_points' => 400, 'reward_product_id' => null],
        ];

        foreach ($achievements as $achievement) {
            DB::table('achievements')->updateOrInsert(
                ['code' => $achievement['code']],
                [
                    'is_active' => true,
                    'title' => $achievement['title'],
                    'description' => $achievement['description'],
                    'metric' => $achievement['metric'],
                    'target' => $achievement['target'],
                    'reward_points' => $achievement['reward_points'],
                    'reward_product_id' => $achievement['reward_product_id'],
                    'updated_at' => $now,
                ]
            );
        }

        $seeded = true;
    }

    private function selectDailyQuestIds($allQuestIds, string $date): array
    {
        $ids = array_values($allQuestIds);
        if (count($ids) <= self::DAILY_ROTATION_COUNT) return $ids;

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
        static $metrics = null;
        if ($metrics !== null) return $metrics;

        $today = now()->toDateString();
        $userId = $user->id;

        $libraryCount = (int) DB::table('user_products')->where('user_id', $userId)->count();
        
        $ordersStats = DB::table('orders')
            ->where('user_id', $userId)
            ->selectRaw('COUNT(*) as count, COALESCE(SUM(total), 0) as spent_total, COUNT(CASE WHEN DATE(created_at) = ? THEN 1 END) as today_count', [$today])
            ->first();

        $reviewsStats = DB::table('reviews')
            ->where('user_id', $userId)
            ->selectRaw('COUNT(*) as count, COUNT(CASE WHEN DATE(created_at) = ? THEN 1 END) as today_count', [$today])
            ->first();

        $favoritesToday = (int) DB::table('favorites')
            ->where('user_id', $userId)
            ->whereDate('created_at', $today)
            ->count();

        $libraryToday = (int) DB::table('user_products')
            ->where('user_id', $userId)
            ->whereDate('created_at', $today)
            ->count();

        $metrics = [
            'library_count' => $libraryCount,
            'orders_count' => (int) $ordersStats->count,
            'reviews_count' => (int) $reviewsStats->count,
            'library_today' => $libraryToday,
            'orders_today' => (int) $ordersStats->today_count,
            'reviews_today' => (int) $reviewsStats->today_count,
            'favorites_today' => $favoritesToday,
            'points_spent_today' => (int) ($ordersStats->spent_total ?? 0),
        ];

        return $metrics;
    }

    public function dailyQuests(Request $request)
    {
        $this->ensureSeeded();

        $user = $request->user();
        $metrics = $this->userMetrics($user);
        $today = now()->toDateString();
        $userId = $user->id;

        $allQuests = DB::table('daily_quests')
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        $selectedIds = $this->selectDailyQuestIds($allQuests->pluck('id')->all(), $today);

        $claimedQuestIds = DB::table('user_daily_quests')
            ->where('user_id', $userId)
            ->where('quest_date', $today)
            ->pluck('daily_quest_id')
            ->all();

        $quests = [];
        foreach ($allQuests->whereIn('id', $selectedIds) as $q) {
            $progress = min((int) ($metrics[$q->metric] ?? 0), (int) $q->target);
            $isClaimed = in_array($q->id, $claimedQuestIds);
            $isCompleted = $progress >= (int) $q->target;

            $quests[] = [
                'id' => $q->id,
                'code' => $q->code,
                'title' => $q->title,
                'description' => $q->description,
                'target' => (int) $q->target,
                'progress' => $progress,
                'reward_points' => (int) $q->reward_points,
                'is_completed' => $isCompleted,
                'is_claimed' => $isClaimed,
                'can_claim' => $isCompleted && !$isClaimed,
            ];
        }

        return response()->json($quests);
    }

    public function claimDailyQuest(Request $request, int $id)
    {
        $this->ensureSeeded();

        $user = $request->user();
        $quest = DB::table('daily_quests')->where('id', $id)->where('is_active', true)->first();
        if (!$quest) return response()->json(['message' => 'Задание не найдено.'], 404);

        $today = now()->toDateString();
        $allActiveIds = DB::table('daily_quests')->where('is_active', true)->pluck('id')->all();
        $selectedIds = $this->selectDailyQuestIds($allActiveIds, $today);
        if (!in_array($id, $selectedIds, true)) return response()->json(['message' => 'Это задание недоступно сегодня.'], 400);

        $already = DB::table('user_daily_quests')
            ->where('user_id', $user->id)
            ->where('daily_quest_id', $quest->id)
            ->where('quest_date', $today)
            ->exists();

        if ($already) return response()->json(['message' => 'Награда за это задание уже получена сегодня.'], 400);

        $metrics = $this->userMetrics($user);
        $progress = (int) ($metrics[$quest->metric] ?? 0);
        if ($progress < (int) $quest->target) return response()->json(['message' => 'Задание ещё не выполнено.'], 400);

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
        $metrics = $this->userMetrics($user);
        $userId = $user->id;

        // Все достижения (активные) — и выполненные, и нет, и заклеймленные
        $achievementsData = DB::table('achievements')
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        $claimedAchievementIds = DB::table('user_achievements')
            ->where('user_id', $userId)
            ->pluck('achievement_id')
            ->all();

        $rewardProductIds = $achievementsData
            ->pluck('reward_product_id')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $productNames = [];
        if (!empty($rewardProductIds)) {
            $products = DB::table('products')
                ->whereIn('id', $rewardProductIds)
                ->pluck('name', 'id')
                ->all();
            foreach ($products as $pid => $pname) {
                $productNames[$pid] = $pname;
            }
        }

        $achievements = [];
        foreach ($achievementsData as $a) {
            $progress = min((int) ($metrics[$a->metric] ?? 0), (int) $a->target);
            $isClaimed = in_array($a->id, $claimedAchievementIds);
            $isCompleted = $progress >= (int) $a->target;

            $achievements[] = [
                'id' => $a->id,
                'code' => $a->code,
                'title' => $a->title,
                'description' => $a->description,
                'target' => (int) $a->target,
                'progress' => $progress,
                'reward_points' => (int) $a->reward_points,
                'reward_product_id' => $a->reward_product_id ? (int) $a->reward_product_id : null,
                'reward_product_name' => $productNames[$a->reward_product_id] ?? null,
                'is_completed' => $isCompleted,
                'is_claimed' => $isClaimed,
                'can_claim' => $isCompleted && !$isClaimed,
            ];
        }

        return response()->json($achievements);
    }

    /**
     * Единый эндпоинт: возвращает и квесты, и достижения за один запрос.
     * Это сокращает количество HTTP-запросов и cold starts на Vercel вдвое.
     */
    public function all(Request $request)
    {
        $this->ensureSeeded();

        $user = $request->user();
        $metrics = $this->userMetrics($user);
        $today = now()->toDateString();
        $userId = $user->id;

        // --- Daily Quests ---
        $allQuests = DB::table('daily_quests')
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        $selectedIds = $this->selectDailyQuestIds($allQuests->pluck('id')->all(), $today);

        $claimedQuestIds = DB::table('user_daily_quests')
            ->where('user_id', $userId)
            ->where('quest_date', $today)
            ->pluck('daily_quest_id')
            ->all();

        $quests = [];
        foreach ($allQuests->whereIn('id', $selectedIds) as $q) {
            $progress = min((int) ($metrics[$q->metric] ?? 0), (int) $q->target);
            $isClaimed = in_array($q->id, $claimedQuestIds);
            $isCompleted = $progress >= (int) $q->target;

            $quests[] = [
                'id' => $q->id,
                'code' => $q->code,
                'title' => $q->title,
                'description' => $q->description,
                'target' => (int) $q->target,
                'progress' => $progress,
                'reward_points' => (int) $q->reward_points,
                'is_completed' => $isCompleted,
                'is_claimed' => $isClaimed,
                'can_claim' => $isCompleted && !$isClaimed,
            ];
        }

        // --- Achievements ---
        $achievementsData = DB::table('achievements')
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        $claimedAchievementIds = DB::table('user_achievements')
            ->where('user_id', $userId)
            ->pluck('achievement_id')
            ->all();

        $rewardProductIds = $achievementsData
            ->pluck('reward_product_id')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $productNames = [];
        if (!empty($rewardProductIds)) {
            $products = DB::table('products')
                ->whereIn('id', $rewardProductIds)
                ->pluck('name', 'id')
                ->all();
            foreach ($products as $pid => $pname) {
                $productNames[$pid] = $pname;
            }
        }

        $achievements = [];
        foreach ($achievementsData as $a) {
            $progress = min((int) ($metrics[$a->metric] ?? 0), (int) $a->target);
            $isClaimed = in_array($a->id, $claimedAchievementIds);
            $isCompleted = $progress >= (int) $a->target;

            $achievements[] = [
                'id' => $a->id,
                'code' => $a->code,
                'title' => $a->title,
                'description' => $a->description,
                'target' => (int) $a->target,
                'progress' => $progress,
                'reward_points' => (int) $a->reward_points,
                'reward_product_id' => $a->reward_product_id ? (int) $a->reward_product_id : null,
                'reward_product_name' => $productNames[$a->reward_product_id] ?? null,
                'is_completed' => $isCompleted,
                'is_claimed' => $isClaimed,
                'can_claim' => $isCompleted && !$isClaimed,
            ];
        }

        return response()->json([
            'quests' => $quests,
            'achievements' => $achievements,
        ]);
    }

    public function claimAchievement(Request $request, int $id)
    {
        $this->ensureSeeded();

        $user = $request->user();
        $achievement = DB::table('achievements')->where('id', $id)->where('is_active', true)->first();
        if (!$achievement) return response()->json(['message' => 'Достижение не найдено.'], 404);

        $already = DB::table('user_achievements')
            ->where('user_id', $user->id)
            ->where('achievement_id', $achievement->id)
            ->exists();

        if ($already) return response()->json(['message' => 'Награда за это достижение уже получена.'], 400);

        $metrics = $this->userMetrics($user);
        $progress = (int) ($metrics[$achievement->metric] ?? 0);
        if ($progress < (int) $achievement->target) return response()->json(['message' => 'Достижение ещё не выполнено.'], 400);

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