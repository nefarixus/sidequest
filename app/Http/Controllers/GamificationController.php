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

        // Простые запросы с агрессивным кэшированием
        $metrics = [
            'library_count' => Cache::remember("user_library_count_{$userId}", now()->addMinutes(5), function() use ($user) {
                return (int) $user->products()->count();
            }),
            'orders_count' => Cache::remember("user_orders_count_{$userId}", now()->addMinutes(5), function() use ($userId) {
                return (int) DB::table('orders')->where('user_id', $userId)->count();
            }),
            'reviews_count' => Cache::remember("user_reviews_count_{$userId}", now()->addMinutes(5), function() use ($userId) {
                return (int) DB::table('reviews')->where('user_id', $userId)->count();
            }),
            'library_today' => Cache::remember("user_library_today_{$userId}", now()->addMinutes(1), function() use ($userId, $today) {
                return (int) DB::table('user_products')->where('user_id', $userId)->whereDate('created_at', $today)->count();
            }),
            'orders_today' => Cache::remember("user_orders_today_{$userId}", now()->addMinutes(1), function() use ($userId, $today) {
                return (int) DB::table('orders')->where('user_id', $userId)->whereDate('created_at', $today)->count();
            }),
            'reviews_today' => Cache::remember("user_reviews_today_{$userId}", now()->addMinutes(1), function() use ($userId, $today) {
                return (int) DB::table('reviews')->where('user_id', $userId)->whereDate('created_at', $today)->count();
            }),
            'favorites_today' => Cache::remember("user_favorites_today_{$userId}", now()->addMinutes(1), function() use ($userId, $today) {
                return (int) DB::table('favorites')->where('user_id', $userId)->whereDate('created_at', $today)->count();
            }),
            'points_spent_today' => Cache::remember("user_points_spent_today_{$userId}", now()->addMinutes(1), function() use ($userId, $today) {
                return (int) DB::table('orders')->where('user_id', $userId)->whereDate('created_at', $today)->sum('total');
            }),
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

        // Кэшируем все активные квесты
        $allQuests = Cache::remember("all_daily_quests", now()->addHours(24), function() {
            return DB::table('daily_quests')
                ->where('is_active', true)
                ->orderBy('id')
                ->get();
        });

        $selectedIds = $this->selectDailyQuestIds($allQuests->pluck('id')->all(), $today);

        $quests = [];
        foreach ($allQuests->whereIn('id', $selectedIds) as $q) {
            $progress = min((int) ($metrics[$q->metric] ?? 0), (int) $q->target);

            $isClaimed = Cache::remember("user_quest_claimed_{$userId}_{$q->id}_{$today}", now()->addMinutes(5), function() use ($userId, $q, $today) {
                return (bool) DB::table('user_daily_quests')
                    ->where('user_id', $userId)
                    ->where('daily_quest_id', $q->id)
                    ->where('quest_date', $today)
                    ->exists();
            });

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

        // Кэшируем все достижения
        $achievementsData = Cache::remember("all_achievements", now()->addHours(24), function() {
            return DB::table('achievements')
                ->where('is_active', true)
                ->orderBy('id')
                ->get();
        });

        $achievements = [];
        foreach ($achievementsData as $a) {
            $progress = min((int) ($metrics[$a->metric] ?? 0), (int) $a->target);

            $isClaimed = Cache::remember("user_achievement_claimed_{$userId}_{$a->id}", now()->addMinutes(5), function() use ($userId, $a) {
                return (bool) DB::table('user_achievements')
                    ->where('user_id', $userId)
                    ->where('achievement_id', $a->id)
                    ->exists();
            });

            $isCompleted = $progress >= (int) $a->target;

            // Кэшируем название продукта
            $rewardProductName = null;
            if ($a->reward_product_id) {
                $rewardProductName = Cache::remember("product_name_{$a->reward_product_id}", now()->addHours(24), function() use ($a) {
                    return DB::table('products')
                        ->where('id', $a->reward_product_id)
                        ->value('name');
                });
            }

            $achievements[] = [
                'id' => $a->id,
                'code' => $a->code,
                'title' => $a->title,
                'description' => $a->description,
                'target' => (int) $a->target,
                'progress' => $progress,
                'reward_points' => (int) $a->reward_points,
                'reward_product_id' => $a->reward_product_id ? (int) $a->reward_product_id : null,
                'reward_product_name' => $rewardProductName,
                'is_completed' => $isCompleted,
                'is_claimed' => $isClaimed,
                'can_claim' => $isCompleted && !$isClaimed,
            ];
        }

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
