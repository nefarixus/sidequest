<?php

namespace App\Http\Controllers;

use App\Models\Achievement;
use App\Models\DailyQuest;
use App\Services\CacheService;
use App\Support\PgBool;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

        $quest = new DailyQuest();
        $quest->code = $data['code'];
        $quest->title = $data['title'];
        $quest->description = $data['description'];
        $quest->metric = $data['metric'];
        $quest->target = $data['target'];
        $quest->reward_points = $data['reward_points'];
        $quest->is_active = PgBool::raw($request->boolean('is_active', true));
        $quest->save();

        // Invalidate cache
        CacheService::invalidateGamificationCache();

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
            $quest->code = Str::slug($data['code'], '_');
        }
        if (isset($data['title'])) {
            $quest->title = $data['title'];
        }
        if (isset($data['description'])) {
            $quest->description = $data['description'];
        }
        if (isset($data['metric'])) {
            $quest->metric = $data['metric'];
        }
        if (isset($data['target'])) {
            $quest->target = $data['target'];
        }
        if (isset($data['reward_points'])) {
            $quest->reward_points = $data['reward_points'];
        }
        if ($request->has('is_active')) {
            $quest->is_active = PgBool::raw($request->boolean('is_active'));
        }
        $quest->save();

        // Invalidate cache
        CacheService::invalidateGamificationCache();

        return response()->json(['message' => 'Задание обновлено.', 'quest' => $quest->fresh()]);
    }

    public function destroyDailyQuest(Request $request, int $id)
    {
        $this->requireAdmin($request);

        $quest = DailyQuest::findOrFail($id);
        // Удаляем связанные записи пользователей (foreign key constraint)
        DB::table('user_daily_quests')->where('daily_quest_id', $id)->delete();
        $quest->delete();

        // Invalidate cache
        CacheService::invalidateGamificationCache();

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

        $achievement = new Achievement();
        $achievement->code = Str::slug($data['code'], '_');
        $achievement->title = $data['title'];
        $achievement->description = $data['description'];
        $achievement->metric = $data['metric'];
        $achievement->target = $data['target'];
        $achievement->reward_points = $data['reward_points'];
        $achievement->reward_product_id = !empty($data['reward_product_id']) ? $data['reward_product_id'] : null;
        $achievement->is_active = PgBool::raw($request->boolean('is_active', true));
        $achievement->save();

        // Invalidate cache
        CacheService::invalidateGamificationCache();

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
            $achievement->code = Str::slug($data['code'], '_');
        }
        if (isset($data['title'])) {
            $achievement->title = $data['title'];
        }
        if (isset($data['description'])) {
            $achievement->description = $data['description'];
        }
        if (isset($data['metric'])) {
            $achievement->metric = $data['metric'];
        }
        if (isset($data['target'])) {
            $achievement->target = $data['target'];
        }
        if (isset($data['reward_points'])) {
            $achievement->reward_points = $data['reward_points'];
        }
        if (array_key_exists('reward_product_id', $data)) {
            $achievement->reward_product_id = !empty($data['reward_product_id']) ? $data['reward_product_id'] : null;
        }
        if ($request->has('is_active')) {
            $achievement->is_active = PgBool::raw($request->boolean('is_active'));
        }
        $achievement->save();

        // Invalidate cache
        CacheService::invalidateGamificationCache();

        return response()->json(['message' => 'Достижение обновлено.', 'achievement' => $achievement->fresh()]);
    }

    public function destroyAchievement(Request $request, int $id)
    {
        $this->requireAdmin($request);

        $achievement = Achievement::findOrFail($id);
        // Удаляем связанные записи пользователей (foreign key constraint)
        DB::table('user_achievements')->where('achievement_id', $id)->delete();
        $achievement->delete();

        // Invalidate cache
        CacheService::invalidateGamificationCache();

        return response()->json(['message' => 'Достижение удалено.']);
    }

    public function metrics(Request $request)
    {
        $this->requireAdmin($request);

        return response()->json(CacheService::getMetrics());
    }

    /**
     * Get metrics list with labels for admin UI dropdown.
     */
    public function metricsWithLabels(Request $request)
    {
        $this->requireAdmin($request);

        return response()->json(CacheService::getGamificationMetricsWithLabels());
    }
}
