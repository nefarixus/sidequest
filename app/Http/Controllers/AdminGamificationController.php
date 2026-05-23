<?php

namespace App\Http\Controllers;

use App\Models\Achievement;
use App\Models\DailyQuest;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminGamificationController extends Controller
{
    public const METRICS = [
        'library_today',
        'library_count',
        'reviews_today',
        'reviews_count',
        'favorites_today',
        'orders_today',
        'orders_count',
        'points_spent_today',
        'high_rated_reviews_today',
        'high_rated_reviews_count',
        'session_minutes_today',
        'total_points_flow',
        'news_read_count',
        'categories_visited_count',
        'favorites_indie_count',
        'daily_streak',
        'advanced_filter_search_count',
        'top100_rank',
        'legend_condition_met',
        'categories_covered_count',
        'reviews_with_rating_ge4_count',
        'points_turnover_total',
        'news_read_today',
        'reviews_50chars_today',
        'ratings_today',
        'catalog_unique_open_today',
        'search_filters_used_today',
        'daily_login_today',
    ];

    private function requireAdmin(Request $request)
    {
        $user = $request->user();
        if (!$user || $user->role !== 'admin') {
            abort(403, 'Доступ запрещён. Требуются права администратора.');
        }
        return $user;
    }

    private function metricRule(): array
    {
        return ['required', 'string', Rule::in(self::METRICS)];
    }

    // ---- Daily quests ----

    public function dailyQuests(Request $request)
    {
        $this->requireAdmin($request);

        return response()->json(
            DailyQuest::orderBy('id')->get()
        );
    }

    public function storeDailyQuest(Request $request)
    {
        $this->requireAdmin($request);

        $data = $request->validate([
            'code'          => 'required|string|max:64|unique:daily_quests,code',
            'title'         => 'required|string|max:255',
            'description'   => 'required|string|max:500',
            'metric'        => $this->metricRule(),
            'target'        => 'required|integer|min:1',
            'reward_points' => 'required|integer|min:0',
            'is_active'     => 'nullable|boolean',
        ]);

        $data['code'] = Str::slug($data['code'], '_');
        $data['is_active'] = $request->boolean('is_active', true);

        $quest = DailyQuest::create($data);

        return response()->json(['message' => 'Задание создано.', 'quest' => $quest], 201);
    }

    public function updateDailyQuest(Request $request, int $id)
    {
        $this->requireAdmin($request);

        $quest = DailyQuest::findOrFail($id);

        $data = $request->validate([
            'code'          => ['sometimes', 'string', 'max:64', Rule::unique('daily_quests', 'code')->ignore($quest->id)],
            'title'         => 'sometimes|string|max:255',
            'description'   => 'sometimes|string|max:500',
            'metric'        => $this->metricRule(),
            'target'        => 'sometimes|integer|min:1',
            'reward_points' => 'sometimes|integer|min:0',
            'is_active'     => 'nullable|boolean',
        ]);

        if (isset($data['code'])) {
            $data['code'] = Str::slug($data['code'], '_');
        }
        if ($request->has('is_active')) {
            $data['is_active'] = $request->boolean('is_active');
        }

        $quest->update($data);

        return response()->json(['message' => 'Задание обновлено.', 'quest' => $quest->fresh()]);
    }

    public function destroyDailyQuest(Request $request, int $id)
    {
        $this->requireAdmin($request);

        DailyQuest::findOrFail($id)->delete();

        return response()->json(['message' => 'Задание удалено.']);
    }

    // ---- Achievements ----

    public function achievements(Request $request)
    {
        $this->requireAdmin($request);

        return response()->json(
            Achievement::with('rewardProduct:id,name')
                ->orderBy('id')
                ->get()
                ->map(fn ($a) => [
                    'id'                  => $a->id,
                    'code'                => $a->code,
                    'title'               => $a->title,
                    'description'         => $a->description,
                    'metric'              => $a->metric,
                    'target'              => $a->target,
                    'reward_points'       => $a->reward_points,
                    'reward_product_id'   => $a->reward_product_id,
                    'reward_product_name' => $a->rewardProduct?->name,
                    'is_active'           => $a->is_active,
                ])
        );
    }

    public function storeAchievement(Request $request)
    {
        $this->requireAdmin($request);

        $data = $request->validate([
            'code'              => 'required|string|max:64|unique:achievements,code',
            'title'             => 'required|string|max:255',
            'description'     => 'required|string|max:500',
            'metric'            => $this->metricRule(),
            'target'            => 'required|integer|min:1',
            'reward_points'     => 'required|integer|min:0',
            'reward_product_id' => 'nullable|exists:products,id',
            'is_active'         => 'nullable|boolean',
        ]);

        $data['code'] = Str::slug($data['code'], '_');
        $data['is_active'] = $request->boolean('is_active', true);
        if (empty($data['reward_product_id'])) {
            $data['reward_product_id'] = null;
        }

        $achievement = Achievement::create($data);

        return response()->json(['message' => 'Достижение создано.', 'achievement' => $achievement], 201);
    }

    public function updateAchievement(Request $request, int $id)
    {
        $this->requireAdmin($request);

        $achievement = Achievement::findOrFail($id);

        $data = $request->validate([
            'code'              => ['sometimes', 'string', 'max:64', Rule::unique('achievements', 'code')->ignore($achievement->id)],
            'title'             => 'sometimes|string|max:255',
            'description'       => 'sometimes|string|max:500',
            'metric'            => $this->metricRule(),
            'target'            => 'sometimes|integer|min:1',
            'reward_points'     => 'sometimes|integer|min:0',
            'reward_product_id' => 'nullable|exists:products,id',
            'is_active'         => 'nullable|boolean',
        ]);

        if (isset($data['code'])) {
            $data['code'] = Str::slug($data['code'], '_');
        }
        if ($request->has('is_active')) {
            $data['is_active'] = $request->boolean('is_active');
        }
        if (array_key_exists('reward_product_id', $data) && empty($data['reward_product_id'])) {
            $data['reward_product_id'] = null;
        }

        $achievement->update($data);

        return response()->json(['message' => 'Достижение обновлено.', 'achievement' => $achievement->fresh()]);
    }

    public function destroyAchievement(Request $request, int $id)
    {
        $this->requireAdmin($request);

        Achievement::findOrFail($id)->delete();

        return response()->json(['message' => 'Достижение удалено.']);
    }

    public function metrics(Request $request)
    {
        $this->requireAdmin($request);

        return response()->json(self::METRICS);
    }

    /**
     * Get metrics list with labels for admin UI dropdown.
     */
    public function metricsWithLabels(Request $request)
    {
        $this->requireAdmin($request);

        $labels = [
            'library_today'              => 'Игр добавлено сегодня',
            'library_count'              => 'Всего игр в библиотеке',
            'reviews_today'              => 'Отзывов написано сегодня',
            'reviews_count'              => 'Всего отзывов написано',
            'favorites_today'            => 'Избранных сегодня',
            'orders_today'               => 'Получено игр сегодня',
            'orders_count'               => 'Всего получено игр',
            'points_spent_today'         => 'Баллов потрачено сегодня',
            'high_rated_reviews_today'   => 'Отзывов 4★+ сегодня',
            'high_rated_reviews_count'   => 'Всего отзывов 4★+',
            'session_minutes_today'      => 'Минут в сессии сегодня',
            'total_points_flow'          => 'Суммарно баллов (накоплено + потрачено)',
            'news_read_count'            => 'Прочитано новостей',
            'categories_visited_count'   => 'Посещено категорий',
            'favorites_indie_count'      => 'Избранных в категории "Инди"',
            'daily_streak'               => 'Дней подряд заходов',
            'advanced_filter_search_count' => 'Поисков с 4+ фильтрами',
            'top100_rank'                => 'Вход в топ-100 рейтинга',
            'legend_condition_met'       => 'Условие легенды выполнено',
            'categories_covered_count'   => 'Открыто всех категорий',
            'reviews_with_rating_ge4_count' => 'Отзывов с рейтингом ≥4★',
            'points_turnover_total'      => 'Суммарный оборот баллов',
            'news_read_today'            => 'Новостей прочитано сегодня',
            'reviews_50chars_today'      => 'Отзывов 50+ символов сегодня',
            'ratings_today'              => 'Оценок поставлено сегодня',
            'catalog_unique_open_today'  => 'Уникальных товаров открыто сегодня',
            'search_filters_used_today'  => 'Фильтров поиска использовано сегодня',
            'daily_login_today'          => 'Ежедневный вход сегодня',
        ];

        $metricsWithLabels = array_map(fn($m) => [
            'value' => $m,
            'label' => $labels[$m] ?? $m,
        ], self::METRICS);

        return response()->json($metricsWithLabels);
    }
}
