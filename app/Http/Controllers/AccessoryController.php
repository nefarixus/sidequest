<?php

namespace App\Http\Controllers;

use App\Models\Accessory;
use App\Models\UserEquippedAccessory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AccessoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $type = $request->input('type');
        $featured = $request->boolean('featured', false);

        $query = Accessory::where('is_active', true);

        if ($type) {
            $query->where('type', $type);
        }

        if ($featured) {
            $query->where('is_featured', true);
        }

        $accessories = $query->orderBy('sort_order')->limit(100)->get();

        $userId = Auth::id();

        $accessoriesWithOwnership = $accessories->map(function ($accessory) use ($userId) {
            $isOwned = $userId ? $accessory->isOwnedBy($userId) : false;
            $isEquipped = $userId ? $this->isEquipped($userId, $accessory) : false;
            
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

        return response()->json([
            'accessories' => $accessoriesWithOwnership,
            'types' => [
                'frame' => 'Рамки',
                'title' => 'Звания',
                'avatar_overlay' => 'Оверлеи',
                'icon' => 'Иконки',
                'effect' => 'Эффекты',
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

        DB::beginTransaction();

        try {
            DB::table('users')->where('id', $user->id)->decrement('points_balance', $accessory->price);

            $user->accessories()->attach($accessory->id, [
                'unlocked_at' => now(),
            ]);

            DB::commit();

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
            DB::rollBack();

            return response()->json([
                'ok' => false,
                'message' => 'Ошибка при покупке. Попробуйте позже.',
            ], 500);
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

        $typeToSlot = [
            'frame' => 'frame',
            'title' => 'title',
            'avatar_overlay' => 'overlay',
            'icon' => 'icon',
            'effect' => 'effect',
        ];

        $slot = $typeToSlot[$accessory->type] ?? null;

        if (!$slot) {
            return response()->json([
                'ok' => false,
                'message' => 'Неизвестный тип аксессуара',
            ], 400);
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

        $validSlots = ['frame', 'title', 'overlay', 'icon', 'effect'];

        if (!in_array($slot, $validSlots)) {
            return response()->json([
                'ok' => false,
                'message' => 'Неверный слот',
            ], 400);
        }

        UserEquippedAccessory::unequip($user->id, $slot);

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

        $owned = $user->accessories()
            ->withPivot('unlocked_at')
            ->orderByDesc('pivot_unlocked_at')
            ->get()
            ->map(fn($a) => [
                'id' => $a->id,
                'name' => $a->name,
                'type' => $a->type,
                'image_url' => $a->image_url,
            ]);

        $equipped = UserEquippedAccessory::getUserEquipped($user->id);

        return response()->json([
            'owned' => $owned,
            'equipped' => $equipped,
            'points' => $user->points_balance,
        ]);
    }

    private function isEquipped(int $userId, Accessory $accessory): bool
    {
        $typeToSlot = [
            'frame' => 'frame',
            'title' => 'title',
            'avatar_overlay' => 'overlay',
            'icon' => 'icon',
            'effect' => 'effect',
        ];

        $slot = $typeToSlot[$accessory->type] ?? null;

        if (!$slot) {
            return false;
        }

        return UserEquippedAccessory::where('user_id', $userId)
            ->where('slot', $slot)
            ->where('accessory_id', $accessory->id)
            ->exists();
    }

    private function clearGamificationCache(int $userId): void
    {
        \Illuminate\Support\Facades\Cache::forget("gamification:all:{$userId}");
        \Illuminate\Support\Facades\Cache::forget("gamification:metrics:{$userId}");
    }
}
