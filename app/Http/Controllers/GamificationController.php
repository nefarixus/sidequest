<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class GamificationController extends Controller
{
    private const DAILY_ROTATION_COUNT = 5;

    /** @var array<int, array<string, int>> */
    private array $metricsByUser = [];

    private function clearGamificationCache(int $userId): void
    {
        Cache::forget("gamification:all:{$userId}");
        Cache::forget("gamification:metrics:{$userId}");
    }

    private function ensureSeeded(): void
    {
        if (Cache::get('gamification_seeded_v2')) {
            return;
        }

        $this->deactivateUnsupportedQuests();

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
            ['code' => 'daily_rate_3_games', 'title' => 'Звёздный смотр', 'description' => 'Поставьте звёздный рейтинг 3 играм из библиотеки', 'metric' => 'high_rated_reviews_today', 'target' => 3, 'reward_points' => 100],
            ['code' => 'daily_session_10min', 'title' => 'Задержавшийся', 'description' => 'Проведите на сайте ≥10 минут', 'metric' => 'session_minutes_today', 'target' => 10, 'reward_points' => 50],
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
            ['code' => 'ach_high_rated_reviews_50', 'title' => 'Строгий критик', 'description' => 'Напишите 50 отзывов с рейтингом ≥4★', 'metric' => 'high_rated_reviews_count', 'target' => 50, 'reward_points' => 2000, 'reward_product_id' => null],
            ['code' => 'ach_total_points_10000', 'title' => 'Магнат', 'description' => 'Накопите и потратьте суммарно 10 000 баллов', 'metric' => 'total_points_flow', 'target' => 10000, 'reward_points' => 1500, 'reward_product_id' => null],
            ['code' => 'ach_news_read_50', 'title' => 'Всезнайка', 'description' => 'Прочитайте 50 публикаций в разделе «Новости»', 'metric' => 'news_read_count', 'target' => 50, 'reward_points' => 500, 'reward_product_id' => null],
            ['code' => 'ach_categories_8', 'title' => 'Исследователь', 'description' => 'Откройте приложения во всех 8+ категориях каталога', 'metric' => 'categories_visited_count', 'target' => 8, 'reward_points' => 800, 'reward_product_id' => null],
            ['code' => 'ach_fav_indie_5', 'title' => 'Ценитель инди', 'description' => 'Добавьте в избранное 5 приложений из категории «Инди / Экспериментальные»', 'metric' => 'favorites_indie_count', 'target' => 5, 'reward_points' => 600, 'reward_product_id' => null],
            ['code' => 'ach_daily_streak_30', 'title' => 'Железная воля', 'description' => 'Выполните хотя бы 1 ежедневное задание 30 дней подряд', 'metric' => 'daily_streak', 'target' => 30, 'reward_points' => 5000, 'reward_product_id' => null],
            ['code' => 'ach_4filters_search', 'title' => 'Мастер фильтрации', 'description' => 'В поиске примените запрос + сортировку + категорию + тег одновременно', 'metric' => 'advanced_filter_search_count', 'target' => 1, 'reward_points' => 300, 'reward_product_id' => null],
            ['code' => 'ach_top100_50000', 'title' => 'Легенда рейтинга', 'description' => 'Наберите 50 000 баллов и войдите в топ-100', 'metric' => 'top100_rank', 'target' => 100, 'reward_points' => 10000, 'reward_product_id' => null],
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

        Cache::forever('gamification_seeded_v2', true);
    }

    /** Задания без реализации в коде — скрываем из ротации. */
    private function deactivateUnsupportedQuests(): void
    {
        $now = now();
        $deactivateAchievements = [
            'ach_referral_clicks_10',
            'ach_reviews_helpful_50',
        ];
        $deactivateDailies = [
            'daily_share_1',
            'daily_rewards_shop_spend_150',
            'daily_library_1',
            'daily_review_1',
            'daily_order_1',
            'daily_session_10m',
        ];

        try {
            DB::table('achievements')->whereIn('code', $deactivateAchievements)->update(['is_active' => false, 'updated_at' => $now]);
            DB::table('daily_quests')->whereIn('code', $deactivateDailies)->update(['is_active' => false, 'updated_at' => $now]);
        } catch (\Exception $e) {
            // tables may not exist during setup
        }
    }

    /** Вызывается при успешном входе (Bearer). */
    public function recordDailyLogin($user): void
    {
        if (!$user) {
            return;
        }

        $this->ensureUserLoginDaysTable();
        $today = now()->toDateString();

        try {
            DB::table('user_login_days')->updateOrInsert(
                ['user_id' => $user->id, 'login_date' => $today],
                ['updated_at' => now(), 'created_at' => now()]
            );
            $this->clearGamificationCache($user->id);
        } catch (\Exception $e) {
            // silent
        }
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
        if (isset($this->metricsByUser[$user->id])) {
            return $this->metricsByUser[$user->id];
        }

        $cacheKey = "gamification:metrics:{$user->id}";
        $cached = Cache::get($cacheKey);
        if ($cached !== null) {
            $this->metricsByUser[$user->id] = $cached;
            return $cached;
        }

        $today = now()->toDateString();
        $userId = $user->id;

        // Базовые метрики
        $libraryCount = (int) DB::table('user_products')->where('user_id', $userId)->count();

        $ordersStats = DB::table('orders')
            ->where('user_id', $userId)
            ->selectRaw(
                'COUNT(*) as count,
                COALESCE(SUM(CASE WHEN DATE(created_at) = ? THEN total ELSE 0 END), 0) as spent_today,
                COUNT(CASE WHEN DATE(created_at) = ? THEN 1 END) as today_count',
                [$today, $today]
            )
            ->first();

        $reviewsStats = DB::table('reviews')
            ->where('user_id', $userId)
            ->selectRaw('COUNT(*) as count, COUNT(CASE WHEN DATE(created_at) = ? THEN 1 END) as today_count', [$today])
            ->first();

        // Отзывы с рейтингом ≥4 (считаем сразу, без ожидания модерации)
        $highRatedReviewsCount = (int) DB::table('reviews')
            ->where('user_id', $userId)
            ->where('rating', '>=', 4)
            ->count();

        $highRatedReviewsToday = (int) DB::table('reviews')
            ->where('user_id', $userId)
            ->where('rating', '>=', 4)
            ->whereDate('created_at', $today)
            ->count();

        $reviews50CharsToday = (int) DB::table('reviews')
            ->where('user_id', $userId)
            ->whereDate('created_at', $today)
            ->whereRaw('CHAR_LENGTH(body) >= 50')
            ->count();

        $ratingsToday = $highRatedReviewsToday;

        $favoritesToday = (int) DB::table('favorites')
            ->where('user_id', $userId)
            ->whereDate('created_at', '=', now())
            ->count();

        $libraryToday = (int) DB::table('user_products')
            ->where('user_id', $userId)
            ->whereDate('created_at', '=', now())
            ->count();

        // Избранное в категории «Инди» (slug indie или experimental)
        $indieCategoryId = (int) DB::table('categories')
            ->whereIn('slug', ['indie', 'experimental', 'indi'])
            ->value('id');

        $favoritesIndieCount = 0;
        if ($indieCategoryId) {
            $favoritesIndieCount = (int) DB::table('favorites')
                ->join('category_product', 'favorites.product_id', '=', 'category_product.product_id')
                ->where('favorites.user_id', $userId)
                ->where('category_product.category_id', $indieCategoryId)
                ->count();
        }

        // Посещённые категории (по товарам в библиотеке, через category_product)
        $categoriesVisitedCount = (int) DB::table('user_products')
            ->join('category_product', 'user_products.product_id', '=', 'category_product.product_id')
            ->where('user_products.user_id', $userId)
            ->distinct('category_product.category_id')
            ->count('category_product.category_id');

        // Прочитанные новости (из таблицы user_news_reads)
        $newsReadCount = 0;
        $newsReadToday = 0;
        try {
            $this->ensureUserNewsReadsTable();
            $newsReadCount = (int) DB::table('user_news_reads')
                ->where('user_id', $userId)
                ->count();
            $newsReadToday = (int) DB::table('user_news_reads')
                ->where('user_id', $userId)
                ->whereDate('read_at', $today)
                ->count();
        } catch (\Exception $e) {
            $newsReadCount = 0;
            $newsReadToday = 0;
        }

        // Общий поток баллов (заработано + потрачено)
        // Заработано: из user_daily_quests, user_achievements
        $claimedPoints = (int) DB::table('user_daily_quests')
            ->join('daily_quests', 'user_daily_quests.daily_quest_id', '=', 'daily_quests.id')
            ->where('user_daily_quests.user_id', $userId)
            ->sum('daily_quests.reward_points');

        $achievementPoints = (int) DB::table('user_achievements')
            ->join('achievements', 'user_achievements.achievement_id', '=', 'achievements.id')
            ->where('user_achievements.user_id', $userId)
            ->sum('achievements.reward_points');

        $spentPoints = (int) DB::table('orders')
            ->where('user_id', $userId)
            ->sum('total');

        $totalPointsFlow = $claimedPoints + $achievementPoints + $spentPoints;

        // Сессия сегодня (минуты из таблицы user_sessions)
        try {
            $sessionMinutesToday = (int) DB::table('user_sessions')
                ->where('user_id', $userId)
                ->whereDate('date', $today)
                ->sum('minutes');
        } catch (\Exception $e) {
            $sessionMinutesToday = 0;
        }

        // Streak: количество дней подряд с выполненным заданием
        $dailyStreak = $this->computeDailyStreak($userId);

        // Топ-100: находим ранг пользователя по баллам
        $rank = DB::table('users')
            ->where('points_balance', '>', $user->points_balance)
            ->count() + 1;

        $advancedFilterSearchCount = 0;
        $searchFiltersUsedToday = 0;
        try {
            $this->ensureUserAdvancedSearchesTable();
            $advancedFilterSearchCount = (int) DB::table('user_advanced_searches')
                ->where('user_id', $userId)
                ->where('filters_count', '>=', 4)
                ->count();
            $searchFiltersUsedToday = (int) DB::table('user_advanced_searches')
                ->where('user_id', $userId)
                ->whereDate('created_at', $today)
                ->where('filters_count', '>=', 3)
                ->count();
        } catch (\Exception $e) {
            $advancedFilterSearchCount = 0;
            $searchFiltersUsedToday = 0;
        }

        $catalogUniqueOpenToday = 0;
        try {
            $this->ensureUserProductViewsTable();
            $catalogUniqueOpenToday = (int) DB::table('user_product_views')
                ->where('user_id', $userId)
                ->whereDate('viewed_on', $today)
                ->distinct('product_id')
                ->count('product_id');
        } catch (\Exception $e) {
            $catalogUniqueOpenToday = 0;
        }

        $dailyLoginToday = 0;
        try {
            $this->ensureUserLoginDaysTable();
            $dailyLoginToday = DB::table('user_login_days')
                ->where('user_id', $userId)
                ->where('login_date', $today)
                ->exists() ? 1 : 0;
        } catch (\Exception $e) {
            $dailyLoginToday = 0;
        }

        $legendEligible = ($user->points_balance >= 50000 && $rank <= 100) ? 1 : 0;
        $top100Progress = $legendEligible ? 100 : 0;

        $metrics = [
            'library_count' => $libraryCount,
            'orders_count' => (int) $ordersStats->count,
            'reviews_count' => (int) $reviewsStats->count,
            'library_today' => $libraryToday,
            'orders_today' => (int) $ordersStats->today_count,
            'reviews_today' => (int) $reviewsStats->today_count,
            'favorites_today' => $favoritesToday,
            'points_spent_today' => (int) ($ordersStats->spent_today ?? 0),
            'high_rated_reviews_count' => $highRatedReviewsCount,
            'high_rated_reviews_today' => $highRatedReviewsToday,
            'ratings_today' => $ratingsToday,
            'reviews_50chars_today' => $reviews50CharsToday,
            'session_minutes_today' => $sessionMinutesToday,
            'total_points_flow' => $totalPointsFlow,
            'points_turnover_total' => $totalPointsFlow,
            'news_read_count' => $newsReadCount,
            'news_read_today' => $newsReadToday,
            'categories_visited_count' => $categoriesVisitedCount,
            'categories_covered_count' => $categoriesVisitedCount,
            'favorites_indie_count' => $favoritesIndieCount,
            'daily_streak' => $dailyStreak,
            'daily_login_today' => $dailyLoginToday,
            'advanced_filter_search_count' => $advancedFilterSearchCount,
            'search_filters_used_today' => $searchFiltersUsedToday,
            'catalog_unique_open_today' => $catalogUniqueOpenToday,
            'reviews_with_rating_ge4_count' => $highRatedReviewsCount,
            'legend_condition_met' => $legendEligible,
            'top100_rank' => $top100Progress,
        ];

        $this->metricsByUser[$user->id] = $metrics;
        Cache::put($cacheKey, $metrics, 60);

        return $metrics;
    }

    private function computeDailyStreak(int $userId): int
    {
        // Берём все дни, когда пользователь выполнил хотя бы одно задание
        $dates = DB::table('user_daily_quests')
            ->where('user_id', $userId)
            ->selectRaw('DISTINCT quest_date')
            ->orderByDesc('quest_date')
            ->pluck('quest_date')
            ->toArray();

        if (empty($dates)) return 0;

        $streak = 1;
        $today = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();

        // Стрека считается только если последнее выполнение было сегодня или вчера
        $lastDate = $dates[0];
        if ($lastDate !== $today && $lastDate !== $yesterday) {
            return 0;
        }

        for ($i = 1; $i < count($dates); $i++) {
            $prev = new \Carbon\Carbon($dates[$i - 1]);
            $curr = new \Carbon\Carbon($dates[$i]);

            if ($prev->diffInDays($curr) === 1) {
                $streak++;
            } else {
                break;
            }
        }

        return $streak;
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
        $user = $request->user();
        $quest = DB::table('daily_quests')->where('id', $id)->where('is_active', true)->first();
        if (!$quest) return response()->json(['message' => 'Задание не найдено.'], 404);

        $today = now()->toDateString();
        $already = DB::table('user_daily_quests')
            ->where('user_id', $user->id)
            ->where('daily_quest_id', $quest->id)
            ->where('quest_date', $today)
            ->exists();

        if ($already) return response()->json(['message' => 'Награда уже получена.'], 400);

        // Быстрая проверка прогресса без полного пересчёта метрик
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

        $this->clearGamificationCache($user->id);

        // Быстрый ответ — фронт сам обновит UI оптимистично
        return response()->json([
            'ok' => true,
            'message' => 'Награда получена!',
            'reward_points' => (int) $quest->reward_points,
        ]);
    }

    public function achievements(Request $request)
    {
        $this->ensureSeeded();

        $user = $request->user();
        $metrics = $this->userMetrics($user);
        $userId = $user->id;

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

    public function all(Request $request)
    {
        $userId = $request->user()->id;
        $payload = Cache::remember("gamification:all:{$userId}", 120, function () use ($request) {
            return $this->buildAllPayload($request);
        });

        return response()
            ->json($payload)
            ->header('Cache-Control', 'private, no-store, no-cache, must-revalidate');
    }

    private function buildAllPayload(Request $request): array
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

        return [
            'quests' => $quests,
            'achievements' => $achievements,
        ];
    }

    public function claimAchievement(Request $request, int $id)
    {
        $user = $request->user();
        $achievement = DB::table('achievements')->where('id', $id)->where('is_active', true)->first();
        if (!$achievement) return response()->json(['message' => 'Достижение не найдено.'], 404);

        $already = DB::table('user_achievements')
            ->where('user_id', $user->id)
            ->where('achievement_id', $achievement->id)
            ->exists();

        if ($already) return response()->json(['message' => 'Награда уже получена.'], 400);

        // Быстрая проверка прогресса без полного пересчёта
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

        $this->clearGamificationCache($user->id);

        // Быстрый ответ — фронт сам обновит UI оптимистично
        return response()->json([
            'ok' => true,
            'message' => 'Награда получена!',
            'reward_points' => (int) $achievement->reward_points,
            'reward_product_id' => $achievement->reward_product_id ? (int) $achievement->reward_product_id : null,
        ]);
    }

    /**
     * Создать таблицу user_sessions, если не существует.
     */
    private function ensureUserSessionsTable(): void
    {
        static $checked = false;
        if ($checked) return;
        $checked = true;

        try {
            DB::select("SELECT 1 FROM user_sessions LIMIT 0");
        } catch (\Exception $e) {
            // Таблица не существует — создаём
            try {
                DB::statement("
                    CREATE TABLE IF NOT EXISTS public.user_sessions (
                        id bigint NOT NULL GENERATED BY DEFAULT AS IDENTITY,
                        user_id bigint NOT NULL,
                        date date NOT NULL,
                        minutes integer DEFAULT 0,
                        created_at timestamp(0) without time zone,
                        updated_at timestamp(0) without time zone,
                        CONSTRAINT user_sessions_pkey PRIMARY KEY (id),
                        CONSTRAINT user_sessions_user_date_unique UNIQUE (user_id, date)
                    )
                ");
            } catch (\Exception $e2) {
                // silent
            }
        }
    }

    /**
     * Создать таблицу user_news_reads, если не существует.
     */
    private function ensureUserNewsReadsTable(): void
    {
        static $checked = false;
        if ($checked) return;
        $checked = true;

        try {
            DB::select("SELECT 1 FROM user_news_reads LIMIT 0");
        } catch (\Exception $e) {
            try {
                DB::statement("
                    CREATE TABLE IF NOT EXISTS public.user_news_reads (
                        id bigint NOT NULL GENERATED BY DEFAULT AS IDENTITY,
                        user_id bigint NOT NULL,
                        news_id bigint NOT NULL,
                        read_at timestamp(0) without time zone,
                        created_at timestamp(0) without time zone,
                        updated_at timestamp(0) without time zone,
                        CONSTRAINT user_news_reads_pkey PRIMARY KEY (id),
                        CONSTRAINT user_news_reads_user_news_unique UNIQUE (user_id, news_id)
                    )
                ");
            } catch (\Exception $e2) {
                // silent
            }
        }
    }

    /**
     * Создать таблицу user_advanced_searches, если не существует.
     */
    private function ensureUserAdvancedSearchesTable(): void
    {
        static $checked = false;
        if ($checked) return;
        $checked = true;

        try {
            DB::select("SELECT 1 FROM user_advanced_searches LIMIT 0");
        } catch (\Exception $e) {
            try {
                DB::statement("
                    CREATE TABLE IF NOT EXISTS public.user_advanced_searches (
                        id bigint NOT NULL GENERATED BY DEFAULT AS IDENTITY,
                        user_id bigint NOT NULL,
                        filters_count integer DEFAULT 0,
                        created_at timestamp(0) without time zone,
                        updated_at timestamp(0) without time zone,
                        CONSTRAINT user_advanced_searches_pkey PRIMARY KEY (id)
                    )
                ");
            } catch (\Exception $e2) {
                // silent
            }
        }
    }

    /**
     * Сохранить время сессии.
     */
    public function pingSession(Request $request)
    {
        $this->ensureUserSessionsTable();

        $user = $request->user();
        $today = now()->toDateString();

        try {
            $updated = DB::table('user_sessions')
                ->where('user_id', $user->id)
                ->where('date', $today)
                ->update(['minutes' => DB::raw('minutes + 1'), 'updated_at' => now()]);

            if ($updated === 0) {
                DB::table('user_sessions')->insert([
                    'user_id' => $user->id,
                    'date' => $today,
                    'minutes' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('users')
                ->where('id', $user->id)
                ->increment('experience', 1);

            $this->updateUserLevel($user->id);

        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()]);
        }

        return response()->json(['ok' => true]);
    }
        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()]);
        }

        return response()->json(['ok' => true]);
    }

    /**
     * Отметить новость как прочитанную.
     */
    public function readNews(Request $request, int $newsId)
    {
        $this->ensureUserNewsReadsTable();

        $user = $request->user();

        DB::table('user_news_reads')->updateOrInsert(
            ['user_id' => $user->id, 'news_id' => $newsId],
            ['read_at' => now(), 'created_at' => now(), 'updated_at' => now()]
        );

        $this->clearGamificationCache($user->id);

        return response()->json(['ok' => true]);
    }

    /**
     * Зафиксировать расширенный поиск (4+ фильтров).
     */
    public function logAdvancedSearch(Request $request)
    {
        $this->ensureUserAdvancedSearchesTable();

        $user = $request->user();

        $request->validate([
            'filters_count' => 'required|integer|min:1',
        ]);

        if ($request->filters_count >= 3) {
            DB::table('user_advanced_searches')->insert([
                'user_id' => $user->id,
                'filters_count' => (int) $request->filters_count,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->clearGamificationCache($user->id);
        }

        return response()->json(['ok' => true]);
    }

    /**
     * Открытие карточки игры (для «Исследователь каталога»).
     */
    public function logProductView(Request $request, int $productId)
    {
        $this->ensureUserProductViewsTable();

        $user = $request->user();
        $today = now()->toDateString();

        try {
            DB::table('user_product_views')->updateOrInsert(
                [
                    'user_id' => $user->id,
                    'product_id' => $productId,
                    'viewed_on' => $today,
                ],
                ['updated_at' => now(), 'created_at' => now()]
            );
            $this->clearGamificationCache($user->id);
        } catch (\Exception $e) {
            return response()->json(['ok' => false], 500);
        }

        return response()->json(['ok' => true]);
    }

    private function ensureUserProductViewsTable(): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;

        try {
            DB::select('SELECT 1 FROM user_product_views LIMIT 0');
        } catch (\Exception $e) {
            try {
                DB::statement('
                    CREATE TABLE IF NOT EXISTS public.user_product_views (
                        id bigint NOT NULL GENERATED BY DEFAULT AS IDENTITY,
                        user_id bigint NOT NULL,
                        product_id bigint NOT NULL,
                        viewed_on date NOT NULL,
                        created_at timestamp(0) without time zone,
                        updated_at timestamp(0) without time zone,
                        CONSTRAINT user_product_views_pkey PRIMARY KEY (id),
                        CONSTRAINT user_product_views_unique UNIQUE (user_id, product_id, viewed_on)
                    )
                ');
            } catch (\Exception $e2) {
                // silent
            }
        }
    }

    private function ensureUserLoginDaysTable(): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;

        try {
            DB::select('SELECT 1 FROM user_login_days LIMIT 0');
        } catch (\Exception $e) {
            try {
                DB::statement('
                    CREATE TABLE IF NOT EXISTS public.user_login_days (
                        id bigint NOT NULL GENERATED BY DEFAULT AS IDENTITY,
                        user_id bigint NOT NULL,
                        login_date date NOT NULL,
                        created_at timestamp(0) without time zone,
                        updated_at timestamp(0) without time zone,
                        CONSTRAINT user_login_days_pkey PRIMARY KEY (id),
                        CONSTRAINT user_login_days_unique UNIQUE (user_id, login_date)
                    )
                ');
            } catch (\Exception $e2) {
                // silent
            }
        }
    }

    private function updateUserLevel(int $userId): void
    {
        $user = DB::table('users')->where('id', $userId)->first();
        if (!$user) return;

        $experience = (int) $user->experience;
        $level = 1;
        $required = 100;
        $currentExp = $experience;

        while ($currentExp >= $required) {
            $currentExp -= $required;
            $level++;
            $required += 50;
        }

        if ($level > $user->level) {
            DB::table('users')
                ->where('id', $userId)
                ->update([
                    'level' => $level,
                    'updated_at' => now(),
                ]);

            try {
                DB::table('notifications')->insert([
                    'user_id' => $userId,
                    'type' => 'level_up',
                    'title' => 'Новый уровень!',
                    'message' => 'Вы достигли уровня ' . $level,
                    'data' => json_encode(['level' => $level]),
                    'is_read' => false,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } catch (\Exception $e) {
                // notifications table may not exist
            }
        } else {
            DB::table('users')
                ->where('id', $userId)
                ->update(['level' => $level]);
        }
    }
}
