<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GamificationController extends Controller
{
    private function ensureSeeded(): void
    {
        if (DB::table('daily_quests')->count() === 0) {
            $now = now();
            DB::table('daily_quests')->insert([
                [
                    'code' => 'daily_library_1',
                    'title' => 'Коллекционер дня',
                    'description' => 'Иметь минимум 1 игру в библиотеке',
                    'metric' => 'library_count',
                    'target' => 1,
                    'reward_points' => 50,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'code' => 'daily_review_1',
                    'title' => 'Критик дня',
                    'description' => 'Иметь минимум 1 отзыв',
                    'metric' => 'reviews_count',
                    'target' => 1,
                    'reward_points' => 70,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'code' => 'daily_order_1',
                    'title' => 'Активный игрок',
                    'description' => 'Иметь минимум 1 заказ',
                    'metric' => 'orders_count',
                    'target' => 1,
                    'reward_points' => 80,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ]);
        }

        if (DB::table('achievements')->count() === 0) {
            $now = now();
            DB::table('achievements')->insert([
                [
                    'code' => 'ach_library_5',
                    'title' => 'Начинающий коллекционер',
                    'description' => 'Соберите 5 игр в библиотеке',
                    'metric' => 'library_count',
                    'target' => 5,
                    'reward_points' => 300,
                    'reward_product_id' => null,
                    'is_active' => true,
                    'created_at' => $now,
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
                    'created_at' => $now,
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
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ]);
        }
    }

    private function userMetrics($user): array
    {
        return [
            'library_count' => (int) $user->products()->count(),
            'orders_count' => (int) DB::table('orders')->where('user_id', $user->id)->count(),
            'reviews_count' => (int) DB::table('reviews')->where('user_id', $user->id)->count(),
        ];
    }

    public function dailyQuests(Request $request)
    {
        $this->ensureSeeded();

        $user = $request->user();
        $metrics = $this->userMetrics($user);
        $today = now()->toDateString();

        $quests = DB::table('daily_quests')
            ->where('is_active', true)
            ->orderBy('id')
            ->get()
            ->map(function ($q) use ($metrics, $user, $today) {
                $progress = min((int) ($metrics[$q->metric] ?? 0), (int) $q->target);
                $claimRow = DB::table('user_daily_quests')
                    ->where('user_id', $user->id)
                    ->where('daily_quest_id', $q->id)
                    ->where('quest_date', $today)
                    ->first();

                $isCompleted = $progress >= (int) $q->target;
                $isClaimed = (bool) $claimRow;

                return [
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
            })
            ->values();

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
        $metrics = $this->userMetrics($user);

        $achievements = DB::table('achievements')
            ->leftJoin('products', 'products.id', '=', 'achievements.reward_product_id')
            ->where('achievements.is_active', true)
            ->select([
                'achievements.*',
                'products.name as reward_product_name',
            ])
            ->orderBy('achievements.id')
            ->get()
            ->map(function ($a) use ($metrics, $user) {
                $progress = min((int) ($metrics[$a->metric] ?? 0), (int) $a->target);
                $claimRow = DB::table('user_achievements')
                    ->where('user_id', $user->id)
                    ->where('achievement_id', $a->id)
                    ->first();

                $isCompleted = $progress >= (int) $a->target;
                $isClaimed = (bool) $claimRow;

                return [
                    'id' => $a->id,
                    'code' => $a->code,
                    'title' => $a->title,
                    'description' => $a->description,
                    'target' => (int) $a->target,
                    'progress' => $progress,
                    'reward_points' => (int) $a->reward_points,
                    'reward_product_id' => $a->reward_product_id ? (int) $a->reward_product_id : null,
                    'reward_product_name' => $a->reward_product_name,
                    'is_completed' => $isCompleted,
                    'is_claimed' => $isClaimed,
                    'can_claim' => $isCompleted && !$isClaimed,
                ];
            })
            ->values();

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
