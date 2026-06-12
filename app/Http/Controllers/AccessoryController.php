<?php

namespace App\Http\Controllers;

use App\Models\Accessory;
use App\Models\UserEquippedAccessory;
use App\Services\PostgresSequenceService;
use App\Support\AccessorySlots;
use App\Support\PgBool;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AccessoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $startTime = microtime(true);
        \Log::info('AccessoryController::index started');
        
        $type = $request->input('type');
        $featured = $request->boolean('featured', false);

        $query = Accessory::whereBool('is_active', true);

        if ($type) {
            $query->where('type', $type);
        }

        if ($featured) {
            $query->whereBool('is_featured', true);
        }

        $accessories = $query->orderBy('sort_order')->limit(100)->get();

        \Log::info('Accessories loaded', ['count' => $accessories->count(), 'time_ms' => (microtime(true) - $startTime) * 1000]);

        $user = Auth::user();

        // Получаем ВСЕ owned accessories за 1 запрос через relationship
        $ownedAccessoryIds = [];
        $equippedMap = [];
        
        if ($user) {
            $ownedAccessoryIds = $user->accessories()->pluck('accessories.id')->toArray();
            
            \Log::info('Owned accessories loaded', ['count' => count($ownedAccessoryIds)]);
            
            // Получаем ВСЕ equipped accessories за 1 запрос
            $equipped = \Illuminate\Support\Facades\DB::table('user_equipped_accessories')
                ->where('user_id', $user->id)
                ->get(['accessory_id', 'slot'])
                ->toArray();
            
            $equippedMap = [];
            foreach ($equipped as $e) {
                $equippedMap[$e->accessory_id] = $e->slot;
            }
            
            \Log::info('Equipped accessories loaded', ['count' => count($equippedMap)]);
        }

        $accessoriesWithOwnership = $accessories->map(function ($accessory) use ($ownedAccessoryIds, $equippedMap) {
            $isOwned = in_array($accessory->id, $ownedAccessoryIds);
            $isEquipped = isset($equippedMap[$accessory->id]);
            
            return [
                'id' => $accessory->id,
                'name' => $accessory->name,
                'slug' => $accessory->slug,
                'type' => $accessory->type,
                'description' => $accessory->description,
                'price' => $accessory->price,
                'image_url' => $accessory->image_url,
                'is_rare' => $accessory->is_rare,
                'is_featured' => $accessory->is_featured,
                'is_owned' => $isOwned,
                'is_equipped' => $isEquipped,
            ];
        });

        $totalTime = (microtime(true) - $startTime) * 1000;
        \Log::info('AccessoryController::index completed', ['total_time_ms' => $totalTime]);

        return response()->json([
            'accessories' => $accessoriesWithOwnership,
            'types' => [
                'title' => 'Звания',
                'frame' => 'Рамка аватара',
                'icon' => 'Иконки',
            ],
        ]);
    }

    public function purchase(Request $request, int $id): JsonResponse
    {
        $user = Auth::user();
        $accessory = Accessory::findOrFail($id);

        if (!$accessory->is_active) {
            return response()->json([
                'ok' => false,
                'message' => 'Этот аксессуар временно недоступен',
            ], 400);
        }

        if ($accessory->isOwnedBy($user->id)) {
            return response()->json([
                'ok' => false,
                'message' => 'У вас уже есть этот аксессуар',
            ], 400);
        }

        $points = $user->points_balance;

        if ($points < $accessory->price) {
            return response()->json([
                'ok' => false,
                'message' => 'Недостаточно баллов',
                'required' => $accessory->price,
                'available' => $points,
            ], 402);
        }

        try {
            $this->executeAccessoryPurchase($user, $accessory);
            $this->clearGamificationCache($user->id);

            return response()->json([
                'ok' => true,
                'message' => "Аксессуар {$accessory->name} приобретён!",
                'accessory' => [
                    'id' => $accessory->id,
                    'name' => $accessory->name,
                    'type' => $accessory->type,
                    'image_url' => $accessory->image_url,
                ],
            ]);
        } catch (\Exception $e) {
            \Log::error('Accessory purchase failed', [
                'user_id' => $user->id,
                'accessory_id' => $id,
                'error' => $e->getMessage(),
            ]);

            $body = [
                'ok' => false,
                'message' => 'Ошибка при покупке. Попробуйте позже.',
            ];
            if (config('app.debug')) {
                $body['error'] = $e->getMessage();
            }

            return response()->json($body, 500);
        }
    }

    /**
     * Без DB::transaction(): Supabase pooler :6543 (transaction mode) не держит multi-statement tx.
     */
    private function executeAccessoryPurchase($user, Accessory $accessory): void
    {
        $price = (int) $accessory->price;
        $now = now();

        DB::table('users')->where('id', $user->id)->decrement('points_balance', $price);

        try {
            $this->insertUserAccessory($user->id, $accessory->id, $now);

            DB::table('orders')->insert([
                'user_id' => $user->id,
                'status' => 'paid_points_accessory',
                'total' => $price,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('notifications')->insert([
                'user_id' => $user->id,
                'type' => 'success',
                'title' => 'Аксессуар приобретён',
                'message' => "Аксессуар {$accessory->name} приобретён за {$price} баллов.",
                'data' => json_encode(['accessory_id' => $accessory->id, 'price' => $price]),
                'is_read' => PgBool::raw(false),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } catch (\Exception $e) {
            DB::table('users')->where('id', $user->id)->increment('points_balance', $price);
            throw $e;
        }
    }

    private function insertUserAccessory(int $userId, int $accessoryId, $now): void
    {
        try {
            DB::table('user_accessories')->insert([
                'user_id' => $userId,
                'accessory_id' => $accessoryId,
                'unlocked_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } catch (\Exception $e) {
            if (!str_contains($e->getMessage(), 'duplicate key') && !str_contains($e->getMessage(), '23505')) {
                throw $e;
            }

            PostgresSequenceService::fixAll();
            DB::table('user_accessories')->insert([
                'user_id' => $userId,
                'accessory_id' => $accessoryId,
                'unlocked_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function equip(Request $request, int $id): JsonResponse
    {
        $user = Auth::user();
        $accessory = Accessory::findOrFail($id);

        if (!$accessory->isOwnedBy($user->id)) {
            return response()->json([
                'ok' => false,
                'message' => 'Сначала купите этот аксессуар',
            ], 403);
        }

        $slot = AccessorySlots::slotForType($accessory->type);

        if (!$slot) {
            return response()->json([
                'ok' => false,
                'message' => 'Неизвестный тип аксессуара',
            ], 400);
        }

        // Рамка аватара: новый слот overlay, старые записи могли быть в frame
        if (AccessorySlots::isAvatarFrameType($accessory->type)) {
            UserEquippedAccessory::unequip($user->id, 'frame');
        }

        UserEquippedAccessory::equip($user->id, $slot, $accessory->id);

        $this->clearGamificationCache($user->id);

        return response()->json([
            'ok' => true,
            'message' => "Аксессуар {$accessory->name} активирован",
        ]);
    }

    public function unequip(Request $request, string $slot): JsonResponse
    {
        $user = Auth::user();

        $validSlots = AccessorySlots::validUnequipSlots();

        if (!in_array($slot, $validSlots)) {
            return response()->json([
                'ok' => false,
                'message' => 'Неверный слот',
            ], 400);
        }

        if (in_array($slot, ['overlay', 'frame'], true)) {
            UserEquippedAccessory::unequip($user->id, 'overlay');
            UserEquippedAccessory::unequip($user->id, 'frame');
        } else {
            UserEquippedAccessory::unequip($user->id, $slot);
        }

        $this->clearGamificationCache($user->id);

        return response()->json([
            'ok' => true,
            'message' => 'Аксессуар снят',
        ]);
    }

    public function profile(Request $request): JsonResponse
    {
        $user = Auth::user();

        // Если не авторизован, возвращаем пустой ответ
        if (!$user) {
            return response()->json([
                'owned' => [],
                'equipped' => [],
                'points' => 0,
            ]);
        }

        $equipped = UserEquippedAccessory::getUserEquipped($user->id);

        // Собираем ID экипированных аксессуаров для проставления флага is_equipped
        $equippedAccessoryIds = collect($equipped)->pluck('accessory.id')->toArray();

        $owned = $user->accessories()
            ->withPivot('unlocked_at')
            ->orderByDesc('pivot_unlocked_at')
            ->get()
            ->map(fn($a) => [
                'id' => $a->id,
                'name' => $a->name,
                'type' => $a->type,
                'image_url' => $a->image_url,
                'is_equipped' => in_array($a->id, $equippedAccessoryIds),
            ]);

        return response()->json([
            'owned' => $owned,
            'equipped' => $equipped,
            'points' => $user->points_balance,
        ]);
    }

    private function isEquipped(int $userId, Accessory $accessory): bool
    {
        $slot = AccessorySlots::slotForType($accessory->type);

        if (!$slot) {
            return false;
        }

        $query = UserEquippedAccessory::where('user_id', $userId)
            ->where('accessory_id', $accessory->id);

        if (AccessorySlots::isAvatarFrameType($accessory->type)) {
            return $query->whereIn('slot', ['overlay', 'frame'])->exists();
        }

        return $query->where('slot', $slot)->exists();
    }

    private function clearGamificationCache(int $userId): void
    {
        \Illuminate\Support\Facades\Cache::forget("gamification:all:{$userId}");
        \Illuminate\Support\Facades\Cache::forget("gamification:metrics:{$userId}");
    }
}